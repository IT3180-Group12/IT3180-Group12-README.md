@include('errors.layout', [
    'code' => 404,
    'title' => __('Page not found'),
    'heading' => __('Oops, this page was not found!'),
    'description' => __('The link may be broken, outdated, or the page may have been removed.'),
])