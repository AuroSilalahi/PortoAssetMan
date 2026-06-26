@if(session('success'))

<div
    class="mb-5 rounded bg-green-100 border border-green-400 p-4">

    {{ session('success') }}

</div>

@endif