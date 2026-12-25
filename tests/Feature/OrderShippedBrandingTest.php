<?php

namespace Tests\Feature;

use Tests\TestCase;

class OrderShippedBrandingTest extends TestCase
{
    public function test_shipped_email_uses_project_name_and_shipping_copy(): void
    {
        // Static source assertions avoid any database access or test fixtures.
        $source = file_get_contents(resource_path('views/emails/order-shipped.blade.php'));
        $this->assertNotFalse($source);
        $this->assertStringContainsString("config('app.project_name')", $source);
        $this->assertStringContainsString('Your order is on its way!', $source);
        $this->assertStringContainsString('$order->tracking_number', $source);
        $this->assertStringContainsString('$order->formatted_shipping_address', $source);
        $this->assertStringNotContainsString('IN<span', $source);
        $this->assertStringNotContainsString('In Him', $source);
        $this->assertStringNotContainsString('Your book has been received!', $source);
    }

    public function test_all_email_templates_have_no_legacy_branding(): void
    {
        $directory = new \RecursiveDirectoryIterator(resource_path('views/emails'));
        $files = new \RecursiveIteratorIterator($directory);
        foreach ($files as $file) {
            if (!$file->isFile() || !str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $source = file_get_contents($file->getPathname());
            $this->assertNotFalse($source);
            $this->assertStringNotContainsString('The Collective', $source, $file->getPathname());
            $this->assertStringNotContainsString('IN.iN', $source, $file->getPathname());
        }
    }

    public function test_shared_email_layout_has_no_legacy_brand_fallback(): void
    {
        $source = file_get_contents(resource_path('views/emails/layouts/email.blade.php'));
        $this->assertNotFalse($source);
        $this->assertStringNotContainsString("env('PROJECT_NAME', 'The Collective')", $source);
        $this->assertStringContainsString("config('app.project_name')", $source);
    }
}
