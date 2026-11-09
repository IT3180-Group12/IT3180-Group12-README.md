<x-layouts::app :title="__('Admin Dashboard')">
    <h1 class="text-xl font-semibold">Admin Dashboard</h1>
    <p>Welcome, {{ auth()->user()->name }} Bình đẹp zai.</p>
</x-layouts::app>