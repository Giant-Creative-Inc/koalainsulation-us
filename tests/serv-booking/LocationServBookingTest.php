<?php
namespace Koala\Beanstalk\Tests;

use Brain\Monkey\Functions;

final class LocationServBookingTest extends TestCase {
 protected function setUp(): void {
  parent::setUp();
  Functions\when('add_action')->justReturn();
  Functions\when('add_filter')->justReturn();
  Functions\when('wp_json_encode')->alias('json_encode');
  Functions\when('wp_unslash')->alias(static fn($value)=>$value);
  $module = dirname(__DIR__).'/location-serv-booking.php';
  if (!is_file($module)) $module=dirname(__DIR__,2).'/wp-content/themes/bricks/beanstalk/location-serv-booking.php';
  if (is_file($module)) require_once $module;
 }
 protected function tearDown(): void {
  unset($_SERVER['REQUEST_URI'],$GLOBALS['koala_serv_has_sidebar']);
  parent::tearDown();
 }
 private function context(string $host = 'staging.koalainsulation.com', string $env = 'staging', array $ids = [4972]): void {
  $_SERVER['REQUEST_URI']='/greater-fort-worth';
  Functions\when('home_url')->justReturn('https://'.$host);
  Functions\when('wp_parse_url')->alias('parse_url');
  Functions\when('wp_get_environment_type')->justReturn($env);
  Functions\when('get_queried_object_id')->justReturn(4972);
  Functions\when('is_singular')->justReturn(true);
  Functions\when('bricks_is_builder')->justReturn(false);
  Functions\when('get_option')->justReturn($ids);
 }
 public function test_only_an_explicit_staging_location_can_enable_serv(): void {
  self::assertTrue(function_exists('koala_beanstalk_serv_booking_enabled'),'The SERV replacement needs an explicit staging-only location gate.');
  $this->context();
  self::assertTrue(koala_beanstalk_serv_booking_enabled());
  $this->context(ids: []);
  self::assertFalse(koala_beanstalk_serv_booking_enabled());
  $this->context(ids: [4969]);
  self::assertFalse(koala_beanstalk_serv_booking_enabled());
  $this->context('koalainsulation.com','production');
  self::assertFalse(koala_beanstalk_serv_booking_enabled());
  $this->context('ca.koalainsulation.com','staging');
  self::assertFalse(koala_beanstalk_serv_booking_enabled());
 }
 public function test_all_pages_under_the_two_location_paths_are_eligible_but_builder_is_excluded(): void {
  $this->context();
  Functions\when('is_singular')->justReturn(false);
  Functions\when('get_queried_object_id')->justReturn(8183);
  foreach(['/greater-fort-worth/services/spray-foam-insulation','/greater-fort-worth/blog/example','/greater-fort-worth/why-koala'] as $path){
   $_SERVER['REQUEST_URI']=$path;
   self::assertTrue(koala_beanstalk_serv_booking_enabled(),$path);
  }
  Functions\when('bricks_is_builder')->justReturn(true);
  self::assertFalse(koala_beanstalk_serv_booking_enabled());
 }
 public function test_location_scope_comes_from_the_route_not_a_shared_post_or_query_string(): void {
  $this->context();
  foreach(['/boulder/blog/shared-post?location=greater-fort-worth','/greater-fort-worth-other','/?location=greater-fort-worth','/services/spray-foam-insulation'] as $path){
   $_SERVER['REQUEST_URI']=$path;
   self::assertFalse(koala_beanstalk_serv_booking_enabled(),$path);
  }
 }
 public function test_scoped_controller_is_not_delayed_until_after_the_first_quote_click(): void {
  $this->context();
  self::assertTrue(function_exists('koala_beanstalk_serv_booking_keep_controller_ready'));
  $result=koala_beanstalk_serv_booking_keep_controller_ready(['existing-exclusion']);
  self::assertContains('existing-exclusion',$result);
  self::assertContains('/beanstalk/assets/location-serv-booking.js',$result);
  $this->context(ids: []);
  self::assertSame(['existing-exclusion'],koala_beanstalk_serv_booking_keep_controller_ready(['existing-exclusion']));
 }
 public function test_only_quote_popup_interactions_are_replaced(): void {
  $this->context();
  self::assertTrue(function_exists('koala_beanstalk_serv_booking_bricks_settings'));
  $settings=['_interactions'=>[
   ['trigger'=>'click','action'=>'show','target'=>'popup','templateId'=>'4865'],
   ['trigger'=>'click','action'=>'show','target'=>'popup','templateId'=>'62511'],
  ]];
  $result=koala_beanstalk_serv_booking_bricks_settings($settings,(object)[]);
  self::assertSame('62511',$result['_interactions'][0]['templateId']);
  self::assertContains(['name'=>'data-serv-open','value'=>'1'],$result['_attributes']);
 }
 public function test_precomputed_bricks_attributes_keep_other_interactions_and_route_quotes_to_serv(): void {
  $this->context();
  self::assertTrue(function_exists('koala_beanstalk_serv_booking_bricks_attributes'));
  $attrs=['data-interactions'=>htmlspecialchars(json_encode([
   ['trigger'=>'click','action'=>'show','target'=>'popup','templateId'=>'4865'],
   ['trigger'=>'click','action'=>'show','target'=>'popup','templateId'=>'62511'],
  ]))];
  $result=koala_beanstalk_serv_booking_bricks_attributes($attrs,(object)[]);
  self::assertSame('1',$result['data-serv-open']);
  self::assertSame('62511',json_decode(html_entity_decode($result['data-interactions']),true)[0]['templateId']);
 }
 public function test_only_existing_sidebar_and_estimate_popup_roots_are_suppressed(): void {
  $this->context();
  self::assertTrue(function_exists('koala_beanstalk_serv_booking_bricks_element'));
  foreach(['ptegrr','ajpvom'] as $id)self::assertFalse(koala_beanstalk_serv_booking_bricks_element(true,(object)['id'=>$id,'settings'=>[]]));
  self::assertFalse(koala_beanstalk_serv_booking_bricks_element(true,(object)['id'=>'fupfkt','settings'=>['_cssClasses'=>'side-bar-form']]));
  self::assertTrue(koala_beanstalk_serv_booking_bricks_element(true,(object)['id'=>'other','settings'=>['_cssClasses'=>'hero-form']]));
  self::assertFalse(koala_beanstalk_serv_booking_bricks_element(false,(object)['id'=>'other','settings'=>[]]));
 }
 public function test_gate_ignores_url_parameters_and_invalid_option_types(): void {
  self::assertTrue(function_exists('koala_beanstalk_serv_booking_enabled'));
  $this->context(ids: []);
  $_GET['serv_booking']='1';
  self::assertFalse(koala_beanstalk_serv_booking_enabled());
  unset($_GET['serv_booking']);
  Functions\when('get_option')->justReturn('4972');
  self::assertFalse(koala_beanstalk_serv_booking_enabled());
 }
 public function test_replacement_disconnects_both_gravity_form_outputs_only_when_enabled(): void {
  self::assertTrue(function_exists('koala_beanstalk_configure_serv_booking'));
  $this->context(ids: []);
  Functions\expect('remove_action')->never();
  koala_beanstalk_configure_serv_booking();
 }
 public function test_enabled_replacement_removes_both_form_renderers_and_their_loaders(): void {
  $this->context();
  Functions\expect('remove_action')->once()->with('wp_body_open','koala_beanstalk_sidebar_preview_output',5);
  Functions\expect('remove_action')->once()->with('wp_footer','koala_beanstalk_sidebar_preview_output',5);
  Functions\expect('remove_action')->once()->with('wp_footer','koala_beanstalk_location_estimate_output',6);
  Functions\expect('remove_action')->once()->with('wp_enqueue_scripts','koala_beanstalk_sidebar_assets',1001);
  Functions\expect('remove_action')->once()->with('wp_enqueue_scripts','koala_beanstalk_location_estimate_assets',1002);
  koala_beanstalk_configure_serv_booking();
  $this->addToAssertionCount(5);
 }
 public function test_replacement_uses_one_widget_for_sidebar_and_popup_to_preserve_entered_details(): void {
  self::assertTrue(function_exists('koala_beanstalk_render_serv_booking'));
  $this->context();
  $GLOBALS['koala_serv_has_sidebar']=true;
  Functions\when('esc_html')->alias('htmlspecialchars');
  Functions\when('esc_attr')->alias('htmlspecialchars');
  Functions\when('esc_url')->alias('htmlspecialchars');
  Functions\when('get_queried_object_id')->justReturn(4972);
  Functions\when('get_post_meta')->justReturn('(817) 984-8797');
  Functions\expect('gravity_form')->never();
  $html=koala_beanstalk_render_serv_booking();
  self::assertSame(1,substr_count($html,'<express-booking-widget '));
  self::assertStringContainsString('friendly-id="koala-insulation-of-dallas-greater-fort-worth"',$html);
  self::assertStringContainsString('api-base="https://dfwbook.koalainsulation.com/"',$html);
  self::assertStringContainsString('data-location-sidebar',$html);
  self::assertStringContainsString('id="koala-location-estimate"',$html);
  self::assertStringContainsString('data-serv-dialog',$html);
  self::assertStringNotContainsString('data-serv-dialog-mount',$html);
  self::assertStringContainsString('tel:8179848797',$html);
  self::assertStringNotContainsString('data-form-endpoint',$html);
  self::assertStringNotContainsString('<iframe',$html);
  self::assertStringContainsString('data-serv-mode="sidebar"',$html);
  self::assertStringNotContainsString('koala-serv-booking__heading',$html);
  self::assertStringContainsString('aria-label="Get a free insulation quote"',$html);
  self::assertStringContainsString('data-estimate-close',$html);
 }
}
