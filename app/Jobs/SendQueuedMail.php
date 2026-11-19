<?php

/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

namespace App\Jobs;

use App\Mail\NotificationMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Deliver one ob_mail_queue row and record the outcome. Failures are kept on
 * the row (status failed, last_error) for the "File d'attente" screen, where
 * an admin can retry them; the job itself does not retry.
 */
class SendQueuedMail implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $queueId) {}

    public function handle(): void
    {
        $row = DB::table('ob_mail_queue')->where('id', $this->queueId)->first();
        if ($row === null || $row->status === 'sent') {
            return;
        }

        try {
            Mail::to($row->recipient, $row->recipient_name)->send(new NotificationMail(
                (string) $row->subject, (string) $row->body_html, (string) $row->body_text, $row->from_name, $row->from_email,
            ));
            DB::table('ob_mail_queue')->where('id', $row->id)->update([
                'status' => 'sent', 'attempts' => $row->attempts + 1, 'last_error' => null,
                'sent_at' => now(), 'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            DB::table('ob_mail_queue')->where('id', $row->id)->update([
                'status' => 'failed', 'attempts' => $row->attempts + 1,
                'last_error' => mb_substr($e->getMessage(), 0, 2000), 'updated_at' => now(),
            ]);
        }
    }
}
