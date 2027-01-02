<?php

test('the liveness endpoint reports process health', function () {
    $this->get('/health/live')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});

test('the readiness endpoint reports database and cache health', function () {
    $this->get('/health/ready')
        ->assertOk()
        ->assertExactJson(['status' => 'ready']);
});
