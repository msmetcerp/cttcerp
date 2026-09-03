<?php

namespace App\Http\Controllers;

use App\Models\CmsContact;
use App\Models\CmsDownload;
use App\Models\CmsEnquiry;
use App\Models\CmsGalleryAlbum;
use App\Models\CmsNotice;
use App\Models\CmsPage;
use App\Models\CmsTeamMember;
use App\Models\Course;
use App\Support\Cms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(Cms $cms): View
    {
        return view('site.home', [
            'banners' => $cms->banners(),
            'ads' => $cms->notices('advertisement', 8),
            'tenders' => $cms->notices('tender', 8),
            'news' => $cms->notices('news', 4),
            'downloads' => $cms->downloads(10),
            'videos' => $cms->videos(4),
            'importantLinks' => $cms->links('important'),
            'extraLinks' => $cms->links('extra'),
            'gstLinks' => $cms->links('gst'),
            'mainMenu' => $cms->menus('main'),
        ]);
    }

    public function page(string $slug): View
    {
        $page = CmsPage::query()->published()->where('slug', $slug)->firstOrFail();

        return view('site.page', compact('page'));
    }

    public function notices(string $type): View
    {
        abort_unless(array_key_exists($type, CmsNotice::TYPES), 404);

        $notices = CmsNotice::query()
            ->published()
            ->where('type', $type)
            ->orderByDesc('published_on')
            ->orderBy('sort')
            ->paginate(20);

        return view('site.notices', [
            'notices' => $notices,
            'type' => $type,
            'heading' => CmsNotice::TYPES[$type],
        ]);
    }

    public function notice(string $slug): View
    {
        $notice = CmsNotice::query()->published()->where('slug', $slug)->firstOrFail();

        return view('site.notice', compact('notice'));
    }

    public function downloads(): View
    {
        $downloads = CmsDownload::query()->published()->orderBy('sort')->orderByDesc('published_on')->get()->groupBy(fn ($d) => $d->category ?: 'General');

        return view('site.downloads', compact('downloads'));
    }

    public function team(): View
    {
        $members = CmsTeamMember::query()->active()->orderBy('sort')->get();

        return view('site.team', compact('members'));
    }

    public function contact(): View
    {
        $centres = CmsContact::query()->active()->where('type', 'centre')->orderBy('sort')->get();
        $departments = CmsContact::query()->active()->where('type', 'department')->orderBy('sort')->get();

        return view('site.contact', compact('centres', 'departments'));
    }

    public function contactSubmit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:4000'],
        ]);

        CmsEnquiry::query()->create($data);

        return back()->with('status', 'Thank you. Your enquiry has been received. CTTC will respond during working hours.');
    }

    public function courses(): View
    {
        $courses = Course::query()
            ->where('is_active', true)
            ->orderBy('course_type')
            ->orderBy('name')
            ->get()
            ->groupBy('course_type');

        return view('site.courses', compact('courses'));
    }

    public function gallery(): View
    {
        $albums = CmsGalleryAlbum::query()->published()->with('photos')->orderBy('sort')->get();

        return view('site.gallery', compact('albums'));
    }

    public function galleryShow(string $slug): View
    {
        $album = CmsGalleryAlbum::query()->published()->where('slug', $slug)->with('photos')->firstOrFail();

        return view('site.gallery-show', compact('album'));
    }

    public function search(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $pages = collect();
        $notices = collect();

        if ($q !== '') {
            $pages = CmsPage::query()->published()
                ->where(function ($query) use ($q) {
                    $query->where('title', 'like', "%{$q}%")
                        ->orWhere('excerpt', 'like', "%{$q}%")
                        ->orWhere('body', 'like', "%{$q}%");
                })
                ->limit(12)
                ->get();

            $notices = CmsNotice::query()->published()
                ->where('title', 'like', "%{$q}%")
                ->limit(12)
                ->get();
        }

        return view('site.search', compact('q', 'pages', 'notices'));
    }
}
