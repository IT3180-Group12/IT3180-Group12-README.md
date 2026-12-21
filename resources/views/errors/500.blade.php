@include('errors.layout', [
    'code' => 500,
    'title' => __('Server error'),
    'heading' => __('Oops, something went wrong!'),
    'description' => __('An unexpected error occurred while processing your request. Please try again shortly.'),
])