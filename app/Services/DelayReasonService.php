<?php

namespace App\Services;

class DelayReasonService
{
    public function generate(?string $cause, string $location): ?string
    {
        if (!$cause) {
            return null;
        }

        $time = date('h:i A');

        return match ($cause) {
            'traffic' => "Traffic congestion near {$location} is slowing the delivery vehicle. Updated at {$time}.",
            'weather' => "Weather conditions around {$location} are affecting the delivery route. Updated at {$time}.",
            'vehicle_issue' => "A minor vehicle issue was reported near {$location}. The team is resolving it. Updated at {$time}.",
            'address_verification' => "The team is verifying the delivery address near {$location} before the final drop. Updated at {$time}.",
            'customer_unavailable' => "The customer could not be reached for confirmation near {$location}. Updated at {$time}.",
            'loading_delay' => "Additional loading and safety checks were required before leaving {$location}. Updated at {$time}.",
            default => "A delivery exception was recorded near {$location}. Updated at {$time}.",
        };
    }
}
