{{-- desktop toolbar; phones keep the week strip --}}
<div class="mt-bar">
    <div class="mt-date">
        <div class="mt-date-num"><b id="mtDayNum"></b><span id="mtDayMonth"></span></div>
        <div>
            <div class="mt-date-title" id="mtTitle"></div>
            <div class="mt-date-sub" id="mtSubtitle"></div>
        </div>
        <div class="mt-nav">
            <button type="button" data-nav="prev" aria-label="Previous">&#8249;</button>
            <button type="button" data-nav="today">Today</button>
            <button type="button" data-nav="next" aria-label="Next">&#8250;</button>
        </div>
    </div>

    <div class="mt-week" id="mtWeek"></div>

    <div class="mt-seg" id="mtViews">
        <button type="button" data-view="resourceTimelineDay">Day</button>
        <button type="button" data-view="timeGridWeek">Week</button>
        <button type="button" data-view="dayGridMonth">Month</button>
        <button type="button" data-view="listWeek">List</button>
    </div>

    <div class="mt-filters">
        <div class="mt-locs" id="mtLocs"></div>
        <div class="mt-stats" id="mtStats"></div>
    </div>
</div>
