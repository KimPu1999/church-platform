<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Permission;

class WebsiteCmsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['website.view', 'website.manage', 'website.publish', 'announcements.manage', 'announcements.publish', 'events.manage', 'gallery.manage', 'gallery.publish', 'media.upload', 'sermons.manage', 'contact.inbox.manage'] as $slug) Permission::firstOrCreate(['slug' => $slug], ['name' => ucwords(str_replace('.', ' ', $slug))]);
        $settings = [
            'branding' => ['church_name' => 'Grace Community Church', 'short_name' => 'Grace Community', 'primary_color' => '#17324D', 'secondary_color' => '#16877D', 'accent_color' => '#C69A48', 'background_color' => '#F6F8FB'],
            'public' => ['address' => '24 Peace Avenue, Yangon, Myanmar', 'phone' => '+95 9 000 000 000', 'email' => 'hello@gracecommunity.test', 'timezone' => 'Asia/Yangon', 'default_language' => 'en', 'description' => 'A welcoming church community growing together in faith, serving Yangon, and making room for every story.'],
            'footer' => ['description' => 'A welcoming church community growing together in faith, serving our city, and making room for every story.', 'copyright' => '© 2026 Grace Community Church. Growing together in faith and community.'],
        ];
        foreach ($settings as $key => $value) DB::table('website_settings')->updateOrInsert(['church_id' => null, 'key' => $key], ['value' => json_encode($value), 'status' => 'published', 'updated_at' => now(), 'created_at' => now()]);

        $sections = [
            ['section_key' => 'hero', 'title' => 'A place to belong, believe, and become.', 'content' => ['subtitle' => 'We are a welcoming community growing together in faith, serving our city, and making room for every story.', 'button_label' => 'Plan your visit', 'button_url' => '/contact', 'secondary_button_label' => 'View events', 'secondary_button_url' => '/events'], 'sort_order' => 10],
            ['section_key' => 'welcome', 'title' => 'Find your place in the story.', 'content' => ['body' => 'Connect with a fellowship, grow through worship and teaching, and serve our city with grace.'], 'sort_order' => 20],
            ['section_key' => 'services', 'title' => 'Gather with us.', 'content' => ['body' => 'There is always room at the table.'], 'sort_order' => 30],
            ['section_key' => 'announcements', 'title' => 'Latest from our church family.', 'content' => ['limit' => 3], 'sort_order' => 40],
            ['section_key' => 'events', 'title' => 'Upcoming events.', 'content' => ['limit' => 3], 'sort_order' => 50],
            ['section_key' => 'fellowships', 'title' => 'Community for every season of life.', 'content' => ['limit' => 4], 'sort_order' => 60],
            ['section_key' => 'sermons', 'title' => 'Words of hope.', 'content' => ['limit' => 3], 'sort_order' => 70],
            ['section_key' => 'visit', 'title' => 'Plan your first visit.', 'content' => ['body' => 'You are welcome here.', 'button_label' => 'Get in touch', 'button_url' => '/contact'], 'sort_order' => 80],
        ];
        foreach ($sections as $section) DB::table('homepage_sections')->updateOrInsert(['church_id' => null, 'section_key' => $section['section_key']], ['title' => $section['title'], 'content' => json_encode($section['content']), 'is_enabled' => true, 'sort_order' => $section['sort_order'], 'status' => 'published', 'published_at' => now(), 'updated_at' => now(), 'created_at' => now()]);

        $navigation = [['menu' => 'header', 'label' => 'About', 'target_url' => '/about', 'sort_order' => 10], ['menu' => 'header', 'label' => 'Announcements', 'target_url' => '/announcements', 'sort_order' => 20], ['menu' => 'header', 'label' => 'Events', 'target_url' => '/events', 'sort_order' => 30], ['menu' => 'header', 'label' => 'Fellowships', 'target_url' => '/fellowships', 'sort_order' => 40], ['menu' => 'header', 'label' => 'Gallery', 'target_url' => '/gallery', 'sort_order' => 50], ['menu' => 'header', 'label' => 'Sermons', 'target_url' => '/sermons', 'sort_order' => 60], ['menu' => 'header', 'label' => 'Contact', 'target_url' => '/contact', 'sort_order' => 70]];
        foreach ($navigation as $item) DB::table('navigation_items')->updateOrInsert(['church_id' => null, 'menu' => $item['menu'], 'target_url' => $item['target_url']], $item + ['link_type' => 'internal', 'is_visible' => true, 'status' => 'published', 'updated_at' => now(), 'created_at' => now()]);

        DB::table('website_pages')->updateOrInsert(['church_id' => null, 'slug' => 'about'], ['title' => 'About Grace Community Church', 'content_blocks' => json_encode([['type' => 'heading', 'text' => 'A place to belong, believe, and become.'], ['type' => 'paragraph', 'text' => 'Grace Community Church is a welcoming community growing together in faith, serving Yangon, and making room for every story.']]), 'seo_title' => 'About the church', 'seo_description' => 'Learn about Grace Community Church.', 'visibility' => 'public', 'status' => 'published', 'published_at' => now(), 'updated_at' => now(), 'created_at' => now()]);
    }
}
