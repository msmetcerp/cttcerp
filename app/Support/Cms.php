<?php

namespace App\Support;

use App\Models\CmsBanner;
use App\Models\CmsDownload;
use App\Models\CmsLink;
use App\Models\CmsMenu;
use App\Models\CmsNotice;
use App\Models\CmsPage;
use App\Models\CmsSetting;
use App\Models\CmsVideo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class Cms
{
    public function setting(string $key, mixed $default = null): mixed
    {
        return CmsSetting::getValue($key, $default);
    }

    public function logoUrl(): string
    {
        $path = $this->setting('logo_path');

        if (filled($path) && Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->url($path);
        }

        if (file_exists(public_path('images/cttc_logo.png'))) {
            return asset('images/cttc_logo.png');
        }

        return asset('images/cttc_logo.svg');
    }

    /**
     * @return Collection<int, CmsMenu>
     */
    public function menus(string $location): Collection
    {
        return CmsMenu::query()
            ->active()
            ->with(['page', 'children' => fn ($q) => $q->active()->with('page')->orderBy('sort')])
            ->where('location', $location)
            ->whereNull('parent_id')
            ->orderBy('sort')
            ->get();
    }

    /**
     * @return Collection<int, CmsNotice>
     */
    public function notices(string $type, int $limit = 8): Collection
    {
        return CmsNotice::query()
            ->published()
            ->where('type', $type)
            ->orderByDesc('is_featured')
            ->orderByDesc('published_on')
            ->orderBy('sort')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, CmsDownload>
     */
    public function downloads(int $limit = 12): Collection
    {
        return CmsDownload::query()->published()->orderBy('sort')->orderByDesc('published_on')->limit($limit)->get();
    }

    /**
     * @return Collection<int, CmsLink>
     */
    public function links(string $group): Collection
    {
        return CmsLink::query()->active()->where('group', $group)->orderBy('sort')->get();
    }

    /**
     * @return Collection<int, CmsBanner>
     */
    public function banners(): Collection
    {
        return CmsBanner::query()->active()->orderBy('sort')->get();
    }

    /**
     * @return Collection<int, CmsVideo>
     */
    public function videos(int $limit = 6): Collection
    {
        return CmsVideo::query()->active()->orderBy('sort')->limit($limit)->get();
    }

    public function page(string $slug): ?CmsPage
    {
        return CmsPage::query()->published()->where('slug', $slug)->first();
    }

    public function heroVideoUrl(): ?string
    {
        $path = $this->setting('hero_video_path');

        if (filled($path) && Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->url($path);
        }

        $url = $this->setting('hero_video_url');
        if (filled($url)) {
            return $url;
        }

        return null;
    }

    public function heroVideoDuration(): int
    {
        $duration = (int) $this->setting('hero_video_duration', 10);
        return $duration > 0 ? $duration : 10;
    }

    public function heroSlideDuration(): int
    {
        $duration = (int) $this->setting('hero_slide_duration', 5);
        return $duration > 0 ? $duration : 5;
    }

    public function heroShowVideo(): bool
    {
        $val = $this->setting('hero_show_video', true);
        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    public function heroAutoplay(): bool
    {
        $val = $this->setting('hero_autoplay', true);
        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return list<string>
     */
    public function heroImages(): array
    {
        $images = $this->setting('hero_images');

        if (empty($images)) {
            return [];
        }

        if (is_string($images)) {
            $decoded = json_decode($images, true);
            if (is_array($decoded)) {
                $images = $decoded;
            } else {
                $images = [$images];
            }
        }

        $urls = [];
        foreach ((array) $images as $path) {
            if (empty($path)) {
                continue;
            }

            if (Storage::disk('public')->exists($path)) {
                $urls[] = Storage::disk('public')->url($path);
            } elseif (file_exists(public_path($path))) {
                $urls[] = asset($path);
            } else {
                $urls[] = Storage::disk('public')->url($path);
            }
        }

        return $urls;
    }

    public function heroBadge(): string
    {
        return (string) $this->setting('hero_badge', 'ADMISSIONS ' . date('Y'));
    }

    public function heroTitle(): string
    {
        return (string) $this->setting('hero_title', 'Welcome to Central Tool Room & Training Centre, Bhubaneswar');
    }

    public function heroPrograms(): string
    {
        return (string) $this->setting('hero_programs', 'Diploma | Post Diploma | Postgraduate | Certificate');
    }

    public function heroNote(): string
    {
        return (string) $this->setting('hero_note', 'Skill Loan enabled for eligible programs');
    }

    public function heroCta1Text(): string
    {
        return (string) $this->setting('hero_cta1_text', 'Apply Now');
    }

    public function heroCta1Url(): string
    {
        return (string) $this->setting('hero_cta1_url', route('site.page', 'admission'));
    }

    public function heroCta2Text(): string
    {
        return (string) $this->setting('hero_cta2_text', 'Explore Courses');
    }

    public function heroCta2Url(): string
    {
        return (string) $this->setting('hero_cta2_url', route('site.courses'));
    }
}
