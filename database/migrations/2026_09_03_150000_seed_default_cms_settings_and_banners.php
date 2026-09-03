<?php

use App\Models\CmsBanner;
use App\Models\CmsSetting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $settings = [
            ['general', 'org_name', 'Organisation name', 'text', 'Central Tool Room & Training Centre, Bhubaneswar', 1],
            ['general', 'org_short_name', 'Short name', 'text', 'CTTC Bhubaneswar', 2],
            ['general', 'tagline', 'Tagline', 'text', 'MSME Technology Centre — A Govt. of India Society', 3],
            ['general', 'ministry', 'Ministry line', 'text', 'Ministry of Micro, Small and Medium Enterprises, Government of India', 4],
            ['general', 'hero_badge', 'Hero Badge', 'text', 'ADMISSIONS 2026', 5],
            ['general', 'hero_title', 'Homepage heading', 'text', 'Welcome to Central Tool Room & Training Centre, Bhubaneswar', 6],
            ['general', 'hero_programs', 'Hero Programs Subtitle', 'text', 'Diploma | Post Diploma | Postgraduate | Certificate', 7],
            ['general', 'hero_note', 'Hero Loan Note', 'text', 'Skill Loan enabled for eligible programs', 8],
            ['general', 'hero_cta1_text', 'Hero Primary Button Text', 'text', 'Apply Now', 9],
            ['general', 'hero_cta1_url', 'Hero Primary Button URL', 'text', '/admission', 10],
            ['general', 'hero_cta2_text', 'Hero Secondary Button Text', 'text', 'Explore Courses', 11],
            ['general', 'hero_cta2_url', 'Hero Secondary Button URL', 'text', '/courses', 12],
            ['general', 'hero_slide_duration', 'Hero Slide Duration', 'text', '5', 13],
            ['general', 'hero_video_duration', 'Hero Video Duration', 'text', '10', 14],
            ['general', 'hero_autoplay', 'Hero Autoplay', 'text', '1', 15],
            ['general', 'hero_show_video', 'Hero Show Video', 'text', '1', 16],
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

        foreach ($settings as [$group, $key, $label, $type, $value, $sort]) {
            CmsSetting::query()->firstOrCreate(
                ['key' => $key],
                compact('group', 'label', 'type', 'value', 'sort')
            );
        }

        if (CmsBanner::count() === 0) {
            CmsBanner::create([
                'title' => 'Welcome to Central Tool Room & Training Centre, Bhubaneswar',
                'subtitle' => 'Diploma | Post Diploma | Postgraduate | Certificate',
                'badge' => 'ADMISSIONS 2026',
                'note' => 'Skill Loan enabled for eligible programs',
                'media_type' => 'image',
                'image_path' => 'images/hero_manufacturing_1786536810610.png',
                'button_text' => 'Apply Now',
                'link_url' => '/admission',
                'button2_text' => 'Explore Courses',
                'button2_url' => '/courses',
                'duration' => 5,
                'sort' => 1,
                'is_active' => true,
            ]);

            CmsBanner::create([
                'title' => 'Advanced Training & Skill Development Programs',
                'subtitle' => 'CAD/CAM, CNC Machining, Tool & Die, Automation & VLSI',
                'badge' => 'MSME TECHNOLOGY CENTRE',
                'note' => 'Skill Loan enabled for eligible programs',
                'media_type' => 'image',
                'image_path' => 'images/training_students_1786536823765.png',
                'button_text' => 'Explore Courses',
                'link_url' => '/courses',
                'button2_text' => 'Download Prospectus',
                'button2_url' => '/downloads',
                'duration' => 5,
                'sort' => 2,
                'is_active' => true,
            ]);

            CmsBanner::create([
                'title' => 'World-Class Manufacturing & Precision Tooling Infrastructure',
                'subtitle' => 'State-of-the-art Tool Room, 3D Metal Printing & Design Consultancy',
                'badge' => 'INDUSTRY 4.0 READY',
                'note' => 'Serving Aerospace, Defence, Automotive and MSME Sectors',
                'media_type' => 'image',
                'image_path' => 'images/campus_building_1786536971665.png',
                'button_text' => 'About CTTC',
                'link_url' => '/about-cttc',
                'button2_text' => 'Contact Us',
                'button2_url' => '/contact',
                'duration' => 5,
                'sort' => 3,
                'is_active' => true,
            ]);
        }
    }

    public function down(): void
    {
        // Keep data intact
    }
};
