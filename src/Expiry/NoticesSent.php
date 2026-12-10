<?php

declare(strict_types=1);

namespace Bpmore\StatamicLifecycle\Expiry;

use Bpmore\StatamicLifecycle\Models\Notification;
use Bpmore\StatamicLifecycle\Notifications\ReminderType;

/** The notices already sent, read from the notifications log for the notice period to count from. */
final class NoticesSent
{
    /**
     * A previous owner's notice does not start the current owner's waiting period.
     *
     * @param  array<string, string>  $owners  current owner IDs keyed by entry ID
     * @return list<Notice>
     */
    public function for(array $owners): array
    {
        $notices = [];

        foreach (array_chunk($owners, 500, true) as $chunk) {
            $rows = Notification::query()
                ->whereIn('entry_id', array_keys($chunk))
                ->where('type', ReminderType::Notice->value)
                ->whereNotNull('action')
                ->get();

            foreach ($rows as $row) {
                if ($row->recipient === ($chunk[$row->entry_id] ?? null)) {
                    $notices[] = new Notice($row->entry_id, $row->action, $row->due_at, $row->sent_at);
                }
            }
        }

        return $notices;
    }
}
