<?php

namespace Database\Seeders;

use App\Models\CmsContact;
use App\Models\CmsDownload;
use App\Models\CmsLink;
use App\Models\CmsMenu;
use App\Models\CmsNotice;
use App\Models\CmsPage;
use App\Models\CmsSetting;
use App\Models\CmsTeamMember;
use App\Models\CmsVideo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CmsWebsiteSeeder extends Seeder
{
    public function run(): void
    {
        $this->settings();
        $pages = $this->pages();
        $this->menus($pages);
        $this->notices();
        $this->downloads();
        $this->links();
        $this->team();
        $this->contacts();
        $this->videos();
    }

    protected function settings(): void
    {
        $rows = [
            ['general', 'org_name', 'Organisation name', 'text', 'Central Tool Room & Training Centre, Bhubaneswar', 1],
            ['general', 'org_short_name', 'Short name', 'text', 'CTTC Bhubaneswar', 2],
            ['general', 'tagline', 'Tagline', 'text', 'MSME Technology Centre — A Govt. of India Society', 3],
            ['general', 'ministry', 'Ministry line', 'text', 'Ministry of Micro, Small and Medium Enterprises, Government of India', 4],
            ['general', 'hero_title', 'Homepage heading', 'text', 'Welcome to Central Tool Room & Training Centre, Bhubaneswar', 5],
            ['about', 'about_intro', 'Homepage intro', 'html', 'In the present scenario of industrialization, particularly in the engineering field, requirements of specialized tools, dies, jigs, fixtures, moulds, gauges and other precision components are indispensable. Simultaneously demand for quality Tool makers, Tool & Product Designers, Skilled manufacturers, PLC & Industrial Automation engineers and Maintenance Engineers is also growing rapidly.', 1],
            ['about', 'about_body', 'About body', 'html', 'Central Tool Room & Training Centre (CTTC), Bhubaneswar is a training, production, design and consultancy centre established under a technical cooperation programme between the Government of India and the Government of Denmark. Land and buildings were contributed by the Government of Odisha. Training activities started in 1991 and tool production in 1995.<br><br>CTTC is unique in imparting industry-oriented long &amp; short term training programmes on CAD/CAM, Tool Design &amp; Manufacturing, Tool &amp; Die Making, CNC Programming &amp; Machining, Machine Maintenance, CCNA, Industrial Automation, VLSI, Hardware &amp; Networking Management, ITI (Machinist/Welder) and more. CTTC believes in <strong>PRACTICE MAKES PERFECT</strong>.', 2],
            ['about', 'vision', 'Vision', 'textarea', 'To become an Internationally Acclaimed Centre of Excellence in the area of Design, Development & Manufacturing of Quality Tools & Components, Project Consultancy & Skill Development.', 3],
            ['about', 'mission', 'Mission', 'textarea', 'To train manpower in tool making and allied engineering trades; develop production facilities of moulds, jigs, fixtures and sophisticated tools for MSMEs; and provide consultancy to improve quality and productivity.', 4],
            ['contact', 'address', 'Address', 'textarea', 'B-36, Chandaka Industrial Area, Bhubaneswar-751024, Odisha', 1],
            ['contact', 'phone', 'Phone', 'text', '91-674-2654700 to 2654772', 2],
            ['contact', 'fax', 'Fax', 'text', '91-674-2654768', 3],
            ['contact', 'email', 'Email', 'text', 'cttc@cttc.gov.in', 4],
            ['contact', 'working_hours', 'Working hours', 'text', 'Monday to Saturday : 09:00 AM to 05:30 PM', 5],
            ['contact', 'weekly_holidays', 'Weekly holidays', 'text', 'All Sundays', 6],
            ['social', 'whatsapp_url', 'WhatsApp channel', 'url', 'https://www.whatsapp.com/channel/', 1],
            ['social', 'youtube_url', 'YouTube', 'url', 'https://www.youtube.com/', 2],
            ['social', 'website_url', 'Official website', 'url', 'https://cttc.gov.in/', 3],
            ['homepage', 'gst_text', 'GST note', 'html', 'GST Council — For GST rates visit <a href="https://www.gstcouncil.gov.in/faq" target="_blank" rel="noopener">www.gstcouncil.gov.in/faq</a> (Hindi or English). GST Facilitation Services for MSMEs.', 1],
            ['homepage', 'footer_note', 'Footer note', 'text', 'Copyright © '.date('Y').', CTTC Bhubaneswar. All Rights Reserved. A Govt. of India Society under the Ministry of MSME.', 2],
        ];

        foreach ($rows as [$group, $key, $label, $type, $value, $sort]) {
            CmsSetting::query()->updateOrCreate(
                ['key' => $key],
                compact('group', 'label', 'type', 'value', 'sort')
            );
        }
    }

    /**
     * @return array<string, CmsPage>
     */
    protected function pages(): array
    {
        $content = [
            'about-cttc' => [
                'About CTTC',
                'History, mandate and activities of CTTC Bhubaneswar.',
                '<p>Central Tool Room &amp; Training Centre (CTTC), Bhubaneswar is an MSME Technology Centre — a Government of India Society under the Ministry of Micro, Small and Medium Enterprises.</p>
<p>It was established under a technical cooperation programme between the Government of India and the Government of Denmark. Infrastructure (land and buildings) was contributed by the Government of Odisha. Training started in 1991 and production in 1995. An outreach Extension Centre was started in November 2007 at Rayagada in the KBK region.</p>
<p>The Centre trains manpower in tool making and allied engineering trades; develops production facilities of moulds, jigs, fixtures and other sophisticated tools for Micro, Small and Medium Enterprises; and provides consultancy primarily to small scale industries.</p>
<h3>Functions</h3>
<ol>
<li>Developing production facilities of moulds, jigs, fixtures, gauges and other sophisticated components, preferably for Small Scale Industries.</li>
<li>Conducting Long Term as well as Short Term Training Programmes in Tool making and allied Engineering trades for freshers and in-service personnel.</li>
<li>Providing common facilities in precision machining and heat treatment.</li>
<li>Providing consultancy for MSMEs in Tool Engineering aimed at improvement in quality and productivity.</li>
</ol>
<p>CTTC imparts Long Term and Short Term courses in tool engineering, CAD/CAM and non-mechanical courses viz. PLC, VLSI, Industrial Automation and more.</p>',
            ],
            'vision' => [
                'Vision',
                'Vision of CTTC Bhubaneswar.',
                '<p>To become an Internationally Acclaimed Centre of Excellence in the area of Design, Development &amp; Manufacturing of Quality Tools &amp; Components, Project Consultancy &amp; Skill Development.</p>',
            ],
            'production' => [
                'Production',
                'Tool room production and common facility services.',
                '<p>The Production Department of CTTC Bhubaneswar started in September 1995. It develops moulds, jigs, fixtures, gauges and other precision components, primarily for MSMEs, and offers common facility services in precision machining and heat treatment.</p>
<h3>Services</h3>
<ul>
<li>Design and manufacture of press tools, moulds, jigs, fixtures and gauges</li>
<li>Precision CNC machining and aerospace manufacturing support</li>
<li>Heat treatment and common facility services</li>
<li>Metal 3D printing facility</li>
<li>Consultancy for quality and productivity improvement</li>
</ul>
<p>For production enquiries contact the Production Department: <strong>0674-2654715</strong>.</p>',
            ],
            'training' => [
                'Training',
                'Long term, short term and industry-oriented skill programmes.',
                '<p>CTTC is unique in imparting industry-oriented long and short term training programmes. The motto is <strong>Practice Makes Perfect</strong>.</p>
<h3>Programmes include</h3>
<ul>
<li>CAD/CAM</li>
<li>Tool Design &amp; Manufacturing / Tool &amp; Die Making</li>
<li>CNC Programming &amp; Machining</li>
<li>Machine Maintenance</li>
<li>Industrial Automation, PLC, VLSI</li>
<li>CCNA, Hardware &amp; Networking Management</li>
<li>ITI (Machinist / Welder)</li>
<li>Diploma courses (DTDM, DIM) and summer internships for engineering students</li>
<li>Emerging technology courses: Java Framework, Data Analytics, Cloud Computing</li>
</ul>
<p>Training Department: <strong>0674-2654742 / 2654743</strong>.</p>',
            ],
            'admission' => [
                'Admission',
                'How to apply for CTTC courses.',
                '<h3>Admission Procedure</h3>
<p>Downloaded Admission Form may be filled in and mailed to Sr. Manager (Training) along with a DD of <strong>Rs. 1000/-</strong> in favour of “Central Tool Room &amp; Training Centre”, payable at Bhubaneswar. In the event of selection this money will be adjusted in the course fee.</p>
<p>Admission notifications are issued after the last date of receipt of applications. Selected candidates are required to pay the fee on the first day of the course.</p>
<p>Hostel / Guest House accommodation is available as per CTTC facilities.</p>
<p>Sr. Manager (Training) on any working day: <strong>0674-2654742 / 2654743</strong>.</p>
<p>Online admission and e-learning links can be published from the dashboard (Downloads and Notices).</p>',
            ],
            'extension-centres' => [
                'Extension Centres',
                'CTTC outreach campuses across Odisha.',
                '<p>CTTC operates extension centres to take skill development closer to industry clusters and KBK districts.</p>
<ul>
<li>Rayagada — UGMIT Campus, behind S.P. Office</li>
<li>Kalinga Nagar, Jajpur — Common Facility Centre, Pankapal</li>
<li>Berhampur — Khodasingi (near ITI)</li>
<li>Bhawanipatna — SDEC Building, Govt. ITI Campus</li>
<li>Keonjhar — Orissa School of Mining Engineering Campus</li>
<li>Balasore — SDEC Building, Government ITI Campus</li>
</ul>
<p>Full addresses and phone numbers are listed on the <a href="/contact">Contact Us</a> page and can be updated from the dashboard.</p>',
            ],
            'facilities' => [
                'Facilities',
                'Technological facilities of CTTC.',
                '<p>CTTC Bhubaneswar houses advanced tool-room, CNC, CAD/CAM, automation, calibration and additive manufacturing facilities, including metal 3D printing.</p>
<p>A detailed machine list can be attached as a downloadable PDF from <strong>Website CMS → Downloads</strong>.</p>
<ul>
<li>CNC machining centres and turning</li>
<li>Tool &amp; die making shops</li>
<li>CAD/CAM laboratories</li>
<li>Industrial automation / PLC labs</li>
<li>Calibration services</li>
<li>Hostel and guest house</li>
</ul>',
            ],
            'rti' => [
                'RTI',
                'Right to Information disclosures.',
                '<p>CTTC Bhubaneswar complies with the Right to Information Act, 2005. Functions and duties under Section 4(1)(b)(i) include training, production of tools for MSMEs, common facility services and consultancy.</p>
<p>Public Information Officer contact and suo motu disclosures can be uploaded under <strong>Downloads</strong> and linked from this page via the dashboard.</p>
<p>Related documents typically include: Vision Statement, Brief History, Organisation Structure, Governing Council, Functions, Powers &amp; Duties, Directory of employees, Budget, Memorandum of Association, and CPIO details.</p>',
            ],
            'faq' => [
                'FAQ',
                'Frequently asked questions and statutory disclosures.',
                '<p>Use this page for FAQs on DTDM/DIM admissions and RTI suo motu items. Attach PDFs from the Downloads module and mention them here.</p>
<ul>
<li>Vision Statement</li>
<li>Brief History of CTTC-Bhubaneswar</li>
<li>Organisation Structure &amp; Governing Council</li>
<li>Functions, powers &amp; duties of officers</li>
<li>Directory of employees and monthly remuneration</li>
<li>Budget allocation and capital expenditure action plan</li>
<li>Memorandum of Association and Personnel Policy Manual</li>
<li>Contact information of Public Information Officer</li>
</ul>',
            ],
            'policies' => [
                'Policies',
                'Payment, refund and privacy policies.',
                '<h3>Payment Policy</h3>
<p>By using the Online Admission system, you agree that:</p>
<ol>
<li>The information provided by you is true and correct to the best of your knowledge.</li>
<li>CTTC, Bhubaneswar reserves the right to change/modify rules relating to admission from time to time.</li>
<li>The decision of CTTC, Bhubaneswar in granting or rejecting admission is final and binding.</li>
<li>You authorize CTTC to charge your Credit Card / Debit Card / Bank account as per the Online Application Form.</li>
<li>Jurisdiction for any disputes is Bhubaneswar, Odisha, India.</li>
<li>CTTC will not be responsible for any damage suffered from use of the services on this site.</li>
</ol>
<h3>Refund and Cancellation Policy</h3>
<p>The admission form fee of Rs. 1000 + transaction charges is non-refundable. Admission fee once paid will not be refunded if the student withdraws. If a student pays twice for one payment, the extra amount will be refunded within 15 to 20 working days via the same source. Transaction fees are not refunded.</p>
<h3>Privacy Policy</h3>
<p>If you are only browsing this website, we do not capture data that identifies you individually. We do not sell, distribute or rent personal information for marketing. Payment information is disclosed only to the Bank / Credit Card Company for approving payment.</p>',
            ],
            'placement' => [
                'Placement',
                'Placement support for CTTC trainees.',
                '<p>CTTC supports placement of trained candidates with industry partners. Placement e-brochure and recruiter information can be published from Downloads and Notices.</p>',
            ],
            'grievance-cell-for-women' => [
                'Grievance Cell for Women',
                'Internal complaints and women grievance cell.',
                '<p>CTTC maintains a Grievance Cell for Women. Contact details of the committee can be updated from this page in the dashboard.</p>
<p>Email: <a href="mailto:cttc@cttc.gov.in">cttc@cttc.gov.in</a> · Phone: 91-674-2654700</p>',
            ],
            'calibration-services' => [
                'Calibration Services',
                'Calibration support for industry.',
                '<p>CTTC offers calibration-related services for industry. Detailed scope, charges and booking process can be published here from the dashboard.</p>',
            ],
            'cttc-incubator' => [
                'CTTC Incubator',
                'Incubation support for start-ups and MSMEs.',
                '<p>CTTC Incubator supports product development, tooling and skill-backed entrepreneurship. Programme details can be updated from the dashboard.</p>',
            ],
            'annual-report' => [
                'Annual Report',
                'Annual reports of CTTC Bhubaneswar.',
                '<p>Annual Report 2024-25 and earlier editions can be attached under <strong>Website CMS → Downloads</strong> and listed here.</p>',
            ],
            'sfurti' => [
                'SFURTI',
                'SFURTI cluster support.',
                '<p>CTTC supports SFURTI cluster activities (for example Bolagarh Indigenous Agarbatti Cluster). Tender and supply notices appear under Tenders and can be updated from the dashboard.</p>',
            ],
            'champions' => [
                'CHAMPIONS',
                'CHAMPIONS portal linkage.',
                '<p>CHAMPIONS is the Government of India portal for MSME support. Visit <a href="https://champions.gov.in/" target="_blank" rel="noopener">champions.gov.in</a>.</p>',
            ],
            'ipfc' => [
                'Patent, Trademark and Design (IPFC)',
                'IP facilitation services.',
                '<p>Intellectual Property Facilitation Centre services (patent, trademark and design registration) can be described here from the dashboard.</p>',
            ],
            'cvo' => [
                'Chief Vigilance Officer',
                'Vigilance contact.',
                '<p>Details of the Chief Vigilance Officer can be published on this page from the dashboard.</p>',
            ],
            'student-feedback' => [
                'Student Feedback',
                'Feedback from trainees.',
                '<p>Link a public form from Forms &amp; Feedback, or collect comments via the Contact enquiry form.</p>',
            ],
        ];

        $pages = [];
        $sort = 1;
        foreach ($content as $slug => [$title, $excerpt, $body]) {
            $pages[$slug] = CmsPage::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'title' => $title,
                    'excerpt' => $excerpt,
                    'body' => $body,
                    'meta_title' => $title.' | CTTC Bhubaneswar',
                    'meta_description' => $excerpt,
                    'is_published' => true,
                    'sort' => $sort++,
                ]
            );
        }

        return $pages;
    }

    /**
     * @param  array<string, CmsPage>  $pages
     */
    protected function menus(array $pages): void
    {
        CmsMenu::query()->whereNotNull('parent_id')->delete();
        CmsMenu::query()->delete();

        $top = [
            ['Home', '/', null, 1],
            ['Production', null, 'production', 2],
            ['Training', null, 'training', 3],
            ['Admission', null, 'admission', 4],
            ['Extension Centre', null, 'extension-centres', 5],
            ['Advert.', '/advertisements', null, 6],
            ['Notice/Tender', '/tenders', null, 7],
            ['Contact Us', '/contact', null, 8],
        ];

        foreach ($top as [$label, $url, $slug, $sort]) {
            CmsMenu::query()->create([
                'location' => 'top',
                'label' => $label,
                'url' => $url,
                'page_id' => $slug ? $pages[$slug]->id : null,
                'sort' => $sort,
                'is_active' => true,
            ]);
        }

        $main = [
            ['About CTTC', 'about-cttc'],
            ['Team CTTC', null, '/team'],
            ['Diploma / Courses', null, '/courses'],
            ['Long Term Courses', 'training'],
            ['Short Term Courses', 'training'],
            ['CTTC Incubator', 'cttc-incubator'],
            ['Calibration Services', 'calibration-services'],
            ['SFURTI', 'sfurti'],
            ['CHAMPIONS', 'champions'],
            ['IPFC Services', 'ipfc'],
            ['Facilities', 'facilities'],
            ['Annual Report', 'annual-report'],
            ['Chief Vigilance Officer', 'cvo'],
            ['Placement', 'placement'],
            ['Photo Gallery', null, '/gallery'],
            ['Student Feedback', 'student-feedback'],
            ['FAQ', 'faq'],
            ['RTI', 'rti'],
            ['Policies', 'policies'],
            ['Grievance Cell for Women', 'grievance-cell-for-women'],
        ];

        $i = 1;
        foreach ($main as $item) {
            $label = $item[0];
            $slug = $item[1] ?? null;
            $url = $item[2] ?? null;
            CmsMenu::query()->create([
                'location' => 'main',
                'label' => $label,
                'url' => $url,
                'page_id' => ($slug && isset($pages[$slug])) ? $pages[$slug]->id : null,
                'sort' => $i++,
                'is_active' => true,
            ]);
        }

        $footer = [
            ['Home', '/', 1],
            ['About', '/page/about-cttc', 2],
            ['Training', '/page/training', 3],
            ['Tenders', '/tenders', 4],
            ['Gallery', '/gallery', 5],
            ['Policies', '/page/policies', 6],
            ['Contact Us', '/contact', 7],
            ['ERP Login', '/admin', 8],
        ];
        foreach ($footer as [$label, $url, $sort]) {
            CmsMenu::query()->create([
                'location' => 'footer',
                'label' => $label,
                'url' => $url,
                'sort' => $sort,
                'is_active' => true,
            ]);
        }
    }

    protected function notices(): void
    {
        $ads = [
            ['Admission Notice for ESDP Free Training Program at CTTC Bhubaneswar', '2026-08-01'],
            ['Admission Notice for August Long Term Course at CTTC Bhubaneswar', '2026-08-01'],
            ['Vacancy Notice for Various Positions at CTTC, Bhubaneswar', '2026-07-15'],
            ['Admission Notice for June & July-2026 Long Term Course at CTTC Bhubaneswar', '2026-06-01'],
            ['Summer Internship Programme for Engineering Students (2026-27) — Online Registration Now', '2026-05-01'],
            ['Admission Notice for April & May-2026 Long Term Course at CTTC Bhubaneswar', '2026-04-01'],
            ['Admission Notice for March-2026 Long Term Course at CTTC Bhubaneswar', '2026-02-19'],
            ['Winter Internship Programme for Engineering Students (2025-26)', '2025-10-27'],
            ['CTTC introduce new future technology courses JAVA FRAMEWORK, DATA ANALYTICS, CLOUD COMPUTING', '2025-03-11'],
        ];

        foreach ($ads as $i => [$title, $date]) {
            CmsNotice::query()->updateOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'type' => 'advertisement',
                    'title' => $title,
                    'body' => '<p>'.$title.'</p><p>Please contact the Training Department (0674-2654742 / 2654743) or watch this space for the official PDF. Files can be attached from the dashboard.</p>',
                    'published_on' => $date,
                    'is_featured' => $i < 3,
                    'is_published' => true,
                    'sort' => $i + 1,
                ]
            );
        }

        $tenders = [
            ['Tender Call Notice for External painting work and repairing work of ITOT building', '2026-08-01'],
            ['Tender Document for Renovation of ATM Counter and Extension of Car Parking area of CTTC, Bhubaneswar', '2026-07-20'],
            ['Supply and Delivery of Raw Materials, Chemicals, Packaging Materials and Spare Parts for Bolagarh Indigenous Agarbatti Cluster', '2026-07-10'],
            ['Registration Form for Vendors', '2026-06-01'],
        ];

        foreach ($tenders as $i => [$title, $date]) {
            CmsNotice::query()->updateOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'type' => 'tender',
                    'title' => $title,
                    'body' => '<p>'.$title.'</p><p>Downloadable tender documents can be attached from <strong>Website CMS → Notices</strong>.</p>',
                    'published_on' => $date,
                    'is_featured' => $i < 2,
                    'is_published' => true,
                    'sort' => $i + 1,
                ]
            );
        }

        CmsNotice::query()->updateOrCreate(
            ['slug' => 'annual-report-2024-25'],
            [
                'type' => 'news',
                'title' => 'CTTC Bhubaneswar Annual Report 2024-25',
                'body' => '<p>The Annual Report 2024-25 is available under Downloads. Upload the PDF from the dashboard to enable direct download.</p>',
                'published_on' => '2026-04-01',
                'is_featured' => true,
                'is_published' => true,
                'sort' => 1,
            ]
        );
    }

    protected function downloads(): void
    {
        $items = [
            ['Details of Candidates and Quantum of Subsidy — SC/ST reimbursement 4th Quarter 2025-26', 'Reports'],
            ['Details of Candidates and Quantum of Subsidy — SC/ST reimbursement 3rd Quarter 2025-26', 'Reports'],
            ['Action plan 9001', 'Quality'],
            ['Annual Report 2024-25', 'Reports'],
            ['Training Calendar 2025-26', 'Training'],
            ['Placement E-Brochure', 'Placement'],
            ['Training Programme Schedule 2025-26', 'Training'],
            ['Information Brochure 2025-26', 'Admission'],
            ['Central Public Information Officer', 'RTI'],
            ['10 Year Business Plan', 'Reports'],
            ['The Child Labour (Prohibition and Regulation) Act', 'Policies'],
            ['Admission-Cum-Registration Form', 'Admission'],
        ];

        foreach ($items as $i => [$title, $category]) {
            CmsDownload::query()->updateOrCreate(
                ['title' => $title],
                [
                    'category' => $category,
                    'description' => 'Published from the official CTTC website. Attach the file from the dashboard.',
                    'external_url' => 'https://cttc.gov.in/',
                    'is_published' => true,
                    'sort' => $i + 1,
                ]
            );
        }
    }

    protected function links(): void
    {
        $extra = [
            ['Ministry of MSME', 'https://msme.gov.in/'],
            ['CHAMPIONS Portal', 'https://champions.gov.in/'],
            ['Gram Tarang', 'https://www.gramtarang.org.in/'],
            ['Portal for Public Grievances', 'https://pgportal.gov.in/'],
            ['Right to Information', 'https://rti.gov.in/'],
            ['National Voter\'s Service Portal', 'https://www.nvsp.in/'],
            ['National Portal of India', 'https://www.india.gov.in/'],
            ['Swachh Bharat Mission', 'https://swachhbharatmission.ddws.gov.in/'],
        ];
        foreach ($extra as $i => [$title, $url]) {
            CmsLink::query()->updateOrCreate(
                ['group' => 'extra', 'title' => $title],
                ['url' => $url, 'is_active' => true, 'sort' => $i + 1]
            );
        }

        $important = [
            ['CTTC Official Website (legacy)', 'https://cttc.gov.in/'],
            ['GST Council FAQ', 'https://www.gstcouncil.gov.in/faq'],
            ['ERP / Admin Login', '/admin'],
        ];
        foreach ($important as $i => [$title, $url]) {
            CmsLink::query()->updateOrCreate(
                ['group' => 'important', 'title' => $title],
                ['url' => $url, 'is_active' => true, 'sort' => $i + 1]
            );
        }

        CmsLink::query()->updateOrCreate(
            ['group' => 'gst', 'title' => 'GST Council'],
            ['url' => 'https://www.gstcouncil.gov.in/', 'is_active' => true, 'sort' => 1]
        );
    }

    protected function team(): void
    {
        $members = [
            ['Mr. L. Rajasekhar', 'General Manager', '0674-2654702', 'rajasekhar.lingam@gmail.com'],
            ['Mr. Rajan K.M.', 'Senior Manager (Training)', '9337118456', 'rajankm07@gmail.com'],
            ['Mr. Achutananda Patra', 'Senior Manager (M&C)', '9437230356', 'anpatra@cttc.gov.in'],
            ['Mr. Samar Singh Patra', 'Senior Manager (Production)', '9437013103', 'patrasamar@gmail.com'],
            ['Mr. Susanta Kumar Rout', 'Senior Manager (A&A)', '9437965670', 'skrout@cttc.gov.in'],
            ['Mr. K. Vijay Kumar', 'Senior Manager, I/C (Production)', '8249304291', 'vijaykumar@cttc.gov.in'],
            ['Mr. Yohan Merupo', 'Manager (Design)', '9437100026', 'memerupo@gmail.com'],
            ['Mr. Satyanarayan Mishra', 'Manager (Training)', '9437230356', 'satya.mishra1971@gmail.com'],
        ];

        foreach ($members as $i => [$name, $designation, $phone, $email]) {
            CmsTeamMember::query()->updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'designation' => $designation,
                    'address' => 'B-36, Chandaka Ind. Area, Patia, Bhubaneswar-751024',
                    'phone' => $phone,
                    'is_active' => true,
                    'sort' => $i + 1,
                ]
            );
        }
    }

    protected function contacts(): void
    {
        $centres = [
            ['Central Tool Room & Training Centre (CTTC), Bhubaneswar', 'MSME Technology Centre, Bhubaneswar (A Govt. of India Society, Ministry of MSME), B-36, Chandaka Industrial Area, Bhubaneswar-751024', '91-674-2654700 to 2654772', 'cttc@cttc.gov.in', 'Fax: 91-674-2654768'],
            ['CTTC Extension Centre, Rayagada', 'UGMIT Campus, Behind S.P. Office, Rayagada-765001, Odisha', '09437147392 / 09853956033', 'cttc@cttc.gov.in', 'Training In Charge / Admission Coordinator'],
            ['CTTC Extension Centre, Kalinga Nagar', 'Jajpur Cluster Development Ltd Campus, Common Facility Centre, Pankapal, Kalinganagar, Jajpur-755026, Odisha', '9861184500 / 8480154204', 'kalinganagarcttc@gmail.com', 'Training In-charge'],
            ['CTTC Extension Centre, Berhampur', 'Khodasingi (Near Industrial Training Institute), Berhampur-760010, Ganjam, Odisha', '7008422867 / 8456861950 / 9337637302', 'bamcttc@gmail.com', 'Admission Coordinator'],
            ['CTTC Extension Centre, Bhawanipatna', 'SDEC Building, Govt. ITI Campus, Bhawanipatna, Kalahandi-766001, Odisha', '9776319872 / 7978476366', 'cttc.bwipec@gmail.com', 'Training In Charge'],
            ['CTTC Extension Centre, Keonjhar', 'Orissa School of Mining Engineering Campus, Dist-Keonjhar, Pin-758001, Odisha', '7326026249', 'pabitramohan99@gmail.com', 'Training in Charge'],
            ['CTTC Extension Centre, Balasore', 'SDEC Building (Government ITI Campus), OT Road, Angaragadia, Dist-Balasore, Pin-756001, Odisha', '9437013103', 'cttc.bec@gmail.com', 'Admission Coordinator'],
        ];

        foreach ($centres as $i => [$name, $address, $phone, $email, $extra]) {
            CmsContact::query()->updateOrCreate(
                ['name' => $name],
                [
                    'type' => 'centre',
                    'address' => $address,
                    'phone' => $phone,
                    'email' => $email,
                    'extra' => $extra,
                    'is_active' => true,
                    'sort' => $i + 1,
                ]
            );
        }

        $depts = [
            ['Training Department', '0674-2654742 / 743'],
            ['Marketing Department', '0674-2654712'],
            ['Purchase Department', '0674-2654710'],
            ['Production Department', '0674-2654715'],
            ['Reception', '0674-2654700 / 770'],
        ];
        foreach ($depts as $i => [$name, $phone]) {
            CmsContact::query()->updateOrCreate(
                ['name' => $name, 'type' => 'department'],
                [
                    'phone' => $phone,
                    'is_active' => true,
                    'sort' => $i + 1,
                ]
            );
        }
    }

    protected function videos(): void
    {
        $videos = [
            ['Feature Videos', 'https://www.youtube.com/results?search_query=CTTC+Bhubaneswar'],
            ['Technological Facilities of CTTC', 'https://www.youtube.com/results?search_query=CTTC+Bhubaneswar+facilities'],
            ['Extension Centre Kalinga Nagar', 'https://www.youtube.com/results?search_query=CTTC+Kalinga+Nagar'],
            ['Aerospace Manufacturing', 'https://www.youtube.com/results?search_query=CTTC+Bhubaneswar+aerospace'],
        ];

        foreach ($videos as $i => [$title, $url]) {
            CmsVideo::query()->updateOrCreate(
                ['title' => $title],
                ['youtube_url' => $url, 'is_active' => true, 'sort' => $i + 1]
            );
        }
    }
}
