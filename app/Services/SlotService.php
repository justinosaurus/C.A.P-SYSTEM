<?php

namespace App\Services;

use App\Exceptions\SlotFullException;
use App\Models\Appointment;
use App\Models\Application;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

/**
 * Enforces the "50 students per day" rule for each appointment type.
 */
class SlotService
{
    public function remaining(string $type, Carbon|string $date): int
    {
        $taken = Appointment::where('type', $type)->whereDate('appointment_date', $date)->count();

        return max(0, config('cics.daily_slots') - $taken);
    }

    /** Bookable weekdays (tomorrow onward) with the number of free slots. */
    public function availableDays(string $type): array
    {
        $days = [];
        $cursor = now()->addDay()->startOfDay();
        $end = now()->addDays(config('cics.booking_window'))->endOfDay();

        while ($cursor <= $end) {
            if ($cursor->isWeekday()) {
                $days[] = [
                    'date'      => $cursor->toDateString(),
                    'label'     => $cursor->format('D, M j, Y'),
                    'remaining' => $this->remaining($type, $cursor),
                ];
            }
            $cursor = $cursor->copy()->addDay();
        }

        return $days;
    }

    /**
     * Book atomically. The row lock keeps two students from taking the last slot at once.
     *
     * @throws SlotFullException
     */
    public function book(Application $application, string $type, string $date): Appointment
    {
        $maxAttempts = max(1, (int) config('cics.daily_slots'));
        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($application, $type, $date) {
                    $existing = Appointment::where('application_id', $application->id)->where('type', $type)->first();
                    if ($existing) {
                        return $existing;
                    }

                    $taken = Appointment::where('type', $type)
                        ->whereDate('appointment_date', $date)
                        ->lockForUpdate()
                        ->count();

                    if ($taken >= config('cics.daily_slots')) {
                        throw new SlotFullException('That date is already full. Please choose another date.');
                    }

                    $appointment = Appointment::create([
                        'application_id' => $application->id,
                        'type' => $type,
                        'appointment_date' => $date,
                        'slot_number' => $taken + 1,
                    ]);
                    $appointment->update(['reference_no' => sprintf(
                        'CICS-%s-%s-%05d',
                        $type === Appointment::EXAM ? 'EX' : 'IN',
                        now()->format('Y'),
                        $appointment->id
                    )]);

                    return $appointment;
                });
            } catch (QueryException $exception) {
                $sqlState = $exception->errorInfo[0] ?? (string) $exception->getCode();
                $message = strtolower($exception->getMessage());
                $uniqueConflict = in_array($sqlState, ['23000', '23505'], true)
                    && (str_contains($message, 'unique') || str_contains($message, 'duplicate'));
                $deadlock = in_array($sqlState, ['40001', '40P01'], true) || str_contains($message, 'deadlock');
                if (! $uniqueConflict && ! $deadlock) {
                    throw $exception;
                }

                $existing = Appointment::where('application_id', $application->id)->where('type', $type)->first();
                if ($existing) {
                    return $existing;
                }
            }
        }

        throw new SlotFullException('That date is busy. Please choose another date and try again.');
    }
}
