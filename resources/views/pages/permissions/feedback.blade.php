@if (session('status'))
    <p role="status" class="rounded-lg bg-green-50 p-4 text-green-900">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <ul role="alert" class="list-disc rounded-lg bg-red-50 p-4 pl-8 text-red-900">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
