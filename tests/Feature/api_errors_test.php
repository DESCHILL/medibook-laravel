<?php

use Tests\TestCase;

final class api_errors_test extends TestCase
{
    public function test_unknown_api_has_original_not_found_contract(): void
    {
        $this->getJson('/api/not_a_route')->assertStatus(404)->assertJsonPath('code','NOT_FOUND');
    }
    public function test_unknown_method_and_path_return_not_found(): void
    {
        foreach (['POST','PUT','DELETE'] as $method) {
            $this->call($method,'/api/not_a_route',[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_ACCEPT'=>'application/json'],'{}')->assertStatus(404)->assertJsonPath('code','NOT_FOUND');
        }
        $this->postJson('/api/auth/me',[])->assertStatus(404)->assertJsonPath('code','NOT_FOUND');
    }
    public function test_invalid_json_precedes_not_found(): void
    {
        $this->call('POST','/api/not_a_route',[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_ACCEPT'=>'application/json'],'{broken')
            ->assertStatus(400)->assertJsonPath('code','INVALID_JSON');
    }
    public function test_json_above_limit_is_rejected(): void
    {
        $body=json_encode(['value'=>str_repeat('x',32768)]);
        $this->call('POST','/api/not_a_route',[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_ACCEPT'=>'application/json'],$body)
            ->assertStatus(413)->assertJsonPath('code','PAYLOAD_TOO_LARGE');
    }
    public function test_unexpected_error_does_not_disclose_details_in_debug_mode(): void
    {
        config(['app.debug'=>true]);
        $this->app['router']->get('api/test_failure',fn () => throw new RuntimeException('private secret and sql query'));
        $this->getJson('/api/test_failure')->assertStatus(500)->assertJsonPath('code','INTERNAL_ERROR')->assertDontSee('private secret')->assertHeader('X-Content-Type-Options','nosniff');
    }
    public function test_api_includes_security_headers(): void
    {
        $this->getJson('/api/not_a_route')->assertStatus(404)
            ->assertHeader('X-Content-Type-Options','nosniff')
            ->assertHeader('X-Frame-Options','SAMEORIGIN')
            ->assertHeader('Cross-Origin-Opener-Policy','same-origin')
            ->assertHeader('Cross-Origin-Resource-Policy','same-origin')
            ->assertHeader('Referrer-Policy','no-referrer');
    }
}
