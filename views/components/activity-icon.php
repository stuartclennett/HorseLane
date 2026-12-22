<?php $drawing=match($activity){
    'Groundwork'=>'<path d="M4 19l4-14h3l4 14M3 19h14M6 13h7M17 6v9m-2-7h5"/>',
    'Schooling'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M12 5v14M3 12h4m10 0h4"/><circle cx="12" cy="12" r="3"/>',
    'Event or Show'=>'<circle cx="12" cy="9" r="6"/><circle cx="12" cy="9" r="3"/><path d="M8 14l-2 7 5-2 1-4 2 6 2-2 3 1-3-6"/>',
    'Hacking'=>'<path d="M2 16l6-8 4 5 4-7 6 10M2 19h7c7 0-4-5 8-5M14 22c7-2-4-4 6-5"/><circle cx="5" cy="5" r="2"/>',
    default=>'<circle cx="12" cy="12" r="8"/><path d="M8 12h8"/>',
}; ?>
<svg class="hl-activity-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><?= $drawing ?></svg>
