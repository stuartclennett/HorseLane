<?php
declare(strict_types=1);
// Old cancelled rows do not establish prior publication. Retain status, entries and history;
// require an explicit organiser publication choice before advertising such legacy shows.
return ["UPDATE organised_events SET is_published=0 WHERE kind='competition' AND status='cancelled'"];
