<?php

namespace App\Support;

use Sentry\Event;

/** Strips personal data from error messages before they leave the server. */
class SentryScrubber
{
    public static function beforeSend(Event $event): Event
    {
        foreach ($event->getExceptions() as $exception) {
            $exception->setValue(self::scrub($exception->getValue()));

            // Stack frames can carry function arguments.
            foreach ($exception->getStacktrace()?->getFrames() ?? [] as $frame) {
                $frame->setVars([]);
            }
        }

        return $event;
    }

    public static function scrub(string $message): string
    {
        // Laravel appends the query, with its values filled in, to database errors.
        $message = preg_replace('/\bSQL: .*/s', 'SQL: [redacted])', $message);

        return preg_replace('/[\w.+-]+@[\w-]+\.[\w.-]+/', '[email]', $message);
    }
}
