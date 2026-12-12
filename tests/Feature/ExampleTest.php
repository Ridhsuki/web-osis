<?php

test('removed root welcome route returns 404', function () {
    $this->get('/')->assertNotFound();
});
