<?php

namespace Workdo\Zatca\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Workdo\LandingPage\Entities\MarketplacePageSetting;


class MarketPlaceSeederTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Model::unguard();
        $module = 'Zatca';

        $data['product_main_banner'] = '';
        $data['product_main_status'] = 'on';
        $data['product_main_heading'] = 'Zatca';
        $data['product_main_description'] = '<p>Saudi Arabia has implemented electronic invoicing regulations, including ZATCA, to promote a digitized economy and e-invoicing. The first phase began on December 4, 2021, followed by the second phase on January 1, 2023. E-invoicing is environmentally conscious, efficient, and secure, reducing administrative restraint, promoting adherence to regulations, and enhancing transparency. This approach also allows the government to closely monitor corporate operations and activities.</p>';
        $data['product_main_demo_link'] = '#';
        $data['product_main_demo_button_text'] = 'View Live Demo';
        $data['dedicated_theme_heading'] = '';
        $data['dedicated_theme_description'] = '';
        $data['dedicated_theme_sections'] = '[{"dedicated_theme_section_image":"","dedicated_theme_section_heading":"What Are The Benefits Of Using ZATCA?","dedicated_theme_section_description":"<p>E-invoicing is now mandatory in Saudi Arabia. Whether B2B, B2G, or B2C, all businesses must comply with the new regulations set by ZATCA. The e-invoicing process is not that different from other countries, but companies will have to share data with ZATCA and report their invoices to them. Storecove is a cloud-based e-invoicing solution that helps businesses comply with the new ZATCA regulations.<\/p>","dedicated_theme_section_cards":{"1":{"title":null,"description":null}}},{"dedicated_theme_section_image":"","dedicated_theme_section_heading":"QR Code For Invoices","dedicated_theme_section_description":"<p>A type of matrix barcode, with a pattern of black and white squares that is machine readable by a QR code scanner or smart device camera in order to enable basic validation of Electronic Invoices and Electronic Notes. For technical details, please refer to the Security Features Implementation Standard.<\/p>","dedicated_theme_section_cards":{"1":{"title":null,"description":null}}}]';
        $data['dedicated_theme_sections_heading'] = '';
        $data['screenshots'] = '[{"screenshots":"","screenshots_heading":"Zatca"},{"screenshots":"","screenshots_heading":"Zatca"},{"screenshots":"","screenshots_heading":"Zatca"},{"screenshots":"","screenshots_heading":"Zatca"},{"screenshots":"","screenshots_heading":"Zatca"}]';
        $data['addon_heading'] = 'Why choose dedicated modules for Your Business?';
        $data['addon_description'] = '<p>With Dash, you can conveniently manage all your business functions from a single location.</p>';
        $data['addon_section_status'] = 'on';   
        $data['whychoose_heading'] = 'Why choose dedicated modules for Your Business?';
        $data['whychoose_description'] = '<p>With Dash, you can conveniently manage all your business functions from a single location.</p>';
        $data['pricing_plan_heading'] = 'Empower Your Workforce with DASH';
        $data['pricing_plan_description'] = '<p>Access over Premium Add-ons for Accounting, HR, Payments, Leads, Communication, Management, and more, all in one place!</p>';
        $data['pricing_plan_demo_link'] = '#';
        $data['pricing_plan_demo_button_text'] = 'View Live Demo';
        $data['pricing_plan_text'] = '{"1":{"title":"Pay-as-you-go"},"2":{"title":"Unlimited installation"},"3":{"title":"Secure cloud storage"}}';
        $data['whychoose_sections_status'] = 'on';
        $data['dedicated_theme_section_status'] = 'on';

        foreach($data as $key => $value){
            if(!MarketplacePageSetting::where('name', '=', $key)->where('module', '=', $module)->exists()){
                MarketplacePageSetting::updateOrCreate(
                [
                    'name' => $key,
                    'module' => $module

                ],
                [
                    'value' => $value
                ]);
            }
        }
    }
}
