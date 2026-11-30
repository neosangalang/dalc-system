<section class="role-dashboard-card guardian-announcement-carousel" aria-labelledby="guardian-notices-title"
    @if($featuredAnnouncements->count() > 1) aria-roledescription="carousel" @endif
    x-data="{
        active: 0, total: @js($featuredAnnouncements->count()), timer: null, hovering: false, manualStatus: '',
        init() {
            if (this.total > 1) this.startRotation();
        },
        startRotation() {
            clearInterval(this.timer);
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
            this.timer = setInterval(() => {
                const focused = this.$root.querySelector('.guardian-notice :focus, :focus-visible');
                if (!document.hidden && !reducedMotion.matches && !this.hovering && !this.imageOpen && !focused) {
                    this.active = (this.active + 1) % this.total;
                }
            }, 8000);
        },
        show(index) {
            this.active = (index + this.total) % this.total;
            this.manualStatus = 'Announcement ' + (this.active + 1) + ' of ' + this.total;
            this.startRotation();
        },
        destroy() { clearInterval(this.timer); }
    }"
    @pointerenter="hovering = $event.pointerType === 'mouse'"
    @pointerleave="hovering = false">

    <h2 id="guardian-notices-title" class="role-card-title guardian-carousel-heading">Recent announcements</h2>

    <div id="guardian-announcement-slides" class="guardian-notice-list" :data-carousel-ready="''">
        @forelse($featuredAnnouncements as $announcement)
            @php $isNew = $newAnnouncementsCount > 0 && $announcement->created_at->gt($seenAnnouncementsAt); @endphp
            <article class="guardian-notice" :data-offstage="active === {{ $loop->index }} ? null : ''"
                :inert="active !== {{ $loop->index }}"
                @if($announcement->image_path) x-data="{ imageLoaded: false, imageFailed: false }" @endif>
                <div class="guardian-notice-copy">
                    <p class="guardian-notice-meta">
                        @if($isNew)<strong class="guardian-notice-new">New</strong>@endif
                        <time datetime="{{ $announcement->created_at->toDateString() }}">{{ $announcement->created_at->format('F j, Y') }}</time>
                        @if($announcement->type && $announcement->type !== 'Center Update')
                            <span class="guardian-notice-type">{{ $announcement->type }}</span>
                        @endif
                    </p>
                    <h3>{{ $announcement->title }}</h3>
                    <p class="guardian-notice-summary">{{ Str::limit($announcement->content, 220) }}</p>
                    <a href="{{ route('guardian.announcements.index', ['date' => $announcement->created_at->toDateString()]) }}#announcement-{{ $announcement->id }}"
                        aria-label="Read announcement: {{ $announcement->title }}" class="guardian-control portal-secondary guardian-notice-read">
                        Read announcement <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>

                @if($announcement->image_path)
                    <button type="button" class="guardian-notice-media" x-show="!imageFailed" x-cloak :disabled="!imageLoaded"
                        @click="$dispatch('open-announcement-image', { src: $refs.picture.currentSrc, title: $refs.picture.dataset.title, trigger: $el })"
                        aria-label="View picture for {{ $announcement->title }}">
                        <img src="{{ asset('storage/' . $announcement->image_path) }}" alt="" decoding="async" x-ref="picture"
                            data-title="{{ $announcement->title }}" :class="{ 'guardian-notice-image-loaded': imageLoaded }"
                            x-init="if ($el.complete) { imageLoaded = $el.naturalWidth > 0; imageFailed = !imageLoaded; }"
                            x-on:load="imageLoaded = true" x-on:error="imageFailed = true">
                        <span class="guardian-notice-media-label" x-show="imageLoaded">
                            <i class="fa-solid fa-expand" aria-hidden="true"></i> View picture
                        </span>
                    </button>
                @endif
            </article>
        @empty
            <p class="guardian-carousel-empty">No announcements have been posted yet.</p>
        @endforelse
    </div>

    @if($featuredAnnouncements->isNotEmpty())
        <div class="guardian-carousel-footer">
            @if($featuredAnnouncements->count() > 1)
                <div class="guardian-carousel-controls" role="group" aria-label="Choose an announcement" x-cloak
                    @keydown.left.prevent="show(active - 1)" @keydown.right.prevent="show(active + 1)">
                    <button type="button" class="guardian-control portal-secondary guardian-carousel-arrow" @click="show(active - 1)"
                        aria-label="Previous announcement" aria-controls="guardian-announcement-slides">
                        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                    </button>
                    @foreach($featuredAnnouncements as $announcement)
                        <button type="button" class="guardian-carousel-dot" @click="show({{ $loop->index }})"
                            :aria-current="active === {{ $loop->index }} ? 'true' : null"
                            aria-label="Show announcement {{ $loop->iteration }} of {{ $loop->count }}" aria-controls="guardian-announcement-slides">
                        </button>
                    @endforeach
                    <button type="button" class="guardian-control portal-secondary guardian-carousel-arrow" @click="show(active + 1)"
                        aria-label="Next announcement" aria-controls="guardian-announcement-slides">
                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
                <p class="sr-only" role="status" x-text="manualStatus"></p>
            @endif
            <a href="{{ route('guardian.announcements.index', ['date' => 'all']) }}" class="guardian-control guardian-carousel-all">
                All announcements
            </a>
        </div>
    @endif
</section>
