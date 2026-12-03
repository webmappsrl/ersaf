<?php

it('redirects the home page to Nova', function () {
    $response = $this->get('/');

    $response->assertRedirect('/nova');
});
