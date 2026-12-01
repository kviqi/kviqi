<?php

/*
|--------------------------------------------------------------------------
| Model prices for runs on API machines
|--------------------------------------------------------------------------
|
| US dollars per million tokens, used to estimate what a run on an API machine cost and to
| stop it at its cost cap. `cache_write` defaults to 1.25 times `input` and `cache_read` to a
| tenth of it. An OpenRouter model such as `anthropic/claude-sonnet-5.5` is looked up without
| its vendor, with dots as dashes. A model that isn't listed records no cost, and its cost cap
| counts it at the `unknown` prices. Add the models you use.
|
*/

return [

    'models' => [
        'claude-fable-5-2' => ['input' => 8.0, 'output' => 40.0, 'cache_read' => 0.2],
        'claude-opus-5-5' => ['input' => 4.0, 'output' => 20.0, 'cache_read' => 0.2],
        'claude-opus-5' => ['input' => 5.0, 'output' => 25.0],
        'claude-opus-4-8' => ['input' => 5.0, 'output' => 25.0],
        'claude-sonnet-5-5' => ['input' => 2.0, 'output' => 10.0, 'cache_read' => 0.1],
        'claude-sonnet-5' => ['input' => 2.0, 'output' => 10.0],
        'claude-sonnet-4-6' => ['input' => 3.0, 'output' => 15.0],
        'claude-haiku-5-5' => ['input' => 0.1, 'output' => 0.5],
        'claude-haiku-4-5' => ['input' => 1.0, 'output' => 5.0],
    ],

    'unknown' => ['input' => 10.0, 'output' => 50.0],

];
