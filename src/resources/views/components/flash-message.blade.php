@if (session('status'))
    <p role="status" class="mb-6 rounded-control bg-success-soft px-4 py-3 text-[15px] font-medium text-primary">{{ session('status') }}</p>
@endif

@if (session('error'))
    <p role="alert" class="mb-6 rounded-control bg-danger-soft px-4 py-3 text-[15px] font-medium text-danger-text">{{ session('error') }}</p>
@endif
