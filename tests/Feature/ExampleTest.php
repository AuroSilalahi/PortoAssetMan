<?php

test('the application redirects to login from the root route', function () {
    $response = $this->get('/');

    $response->assertRedirect('/login');
});
