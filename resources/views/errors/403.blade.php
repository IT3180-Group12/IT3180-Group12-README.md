@include('errors.layout', [
    'code' => 403,
    'title' => __('Access denied'),
    'heading' => __('Oops, you do not have permission!'),
    'description' => __('Your account does not have the required privileges for this resource.'),
])