<?php
declare(strict_types=1);

namespace HorseLane\View;

final class PreviewData
{
    // Presentation fixtures only. No accounts, memberships, entitlements or authorised contexts exist.
    public static function forSurface(string $surface): array
    {
        return match ($surface) {
            'my' => ['context' => 'My HorseLane', 'eyebrow' => 'Your personal space', 'title' => 'Good morning, Alex.',
                'intro' => 'Your horses, your plans, and a little room to enjoy the day.', 'nav' => [['house', 'Overview', 'overview'], ['heart', 'Your horses', 'horses'], ['calendar3', 'Coming up', 'coming-up'], ['archive', 'Your history', 'history']]],
            'app' => ['context' => 'Organisation preview', 'eyebrow' => 'Oak & Meadow · All locations', 'title' => 'A clear view of the day.',
                'intro' => 'The details that need your attention, in one considered workspace.', 'nav' => [['house', 'Overview', 'overview'], ['geo-alt', 'Location context', 'locations'], ['calendar3', 'Example requests', 'requests'], ['check2-square', 'Today’s overview', 'today']]],
            'admin' => ['context' => 'Platform administration · Preview', 'eyebrow' => 'HorseLane operations', 'title' => 'Quietly keeping things running.',
                'intro' => 'A restrained operator workspace, with privilege and context kept clear.', 'nav' => [['activity', 'Overview', 'overview'], ['buildings', 'Organisation metadata', 'organisations'], ['shield-check', 'Access boundaries', 'boundaries']]],
            'book' => ['context' => 'Public booking preview', 'eyebrow' => 'Oak & Meadow Equestrian', 'title' => 'A little space to ride.',
                'intro' => 'Make time for your horse in a welcoming countryside setting. Everyone starts with a clear view of what’s available.', 'nav' => [['house', 'Welcome', 'overview'], ['geo-alt', 'Our facilities', 'facilities'], ['calendar3', 'Example availability', 'availability'], ['info-circle', 'Before you visit', 'visit']]],
            default => throw new \InvalidArgumentException('Unknown preview surface.'),
        };
    }
}
