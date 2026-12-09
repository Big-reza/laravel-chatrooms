<?php

test('guests are redirected to login from chat home', function () {
    $response = $this->get(route('home'));

    $response->assertRedirect(route('login'));
});
