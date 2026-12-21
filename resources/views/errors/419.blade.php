@include('errors.layout', [
    'code' => 419,
    'title' => __('Session expired'),
    'heading' => __('Oops, your session has expired!'),
    'description' => __('Please reload the page and submit your request again.'),
    'showReload' => true,
])