<?php

test('anyone can view the API documentation', function (): void {
    $response = $this->get('/api-docs');

    $response->assertOk();
    $response->assertViewIs('scribe.index');
});
