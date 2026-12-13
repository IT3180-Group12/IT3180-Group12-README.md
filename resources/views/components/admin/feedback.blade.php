{{-- Thông báo kết quả thao tác. Dùng: <x-admin.feedback :message="$feedback" :type="$feedbackType" /> --}}
@props(['message' => null, 'type' => 'success'])

@if (filled($message))
    <div role="{{ $type === 'error' ? 'alert' : 'status' }}"
         @class([
             'mb-6 rounded-xl border bg-surface px-4 py-3 text-sm font-medium',
             'border-danger text-danger' => $type === 'error',
             'border-success text-success' => $type !== 'error',
         ])>
        {{ $message }}
    </div>
@endif