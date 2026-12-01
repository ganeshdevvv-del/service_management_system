
<form action="{{ route('logout') }}" method="POST">
    @csrf

    <button type="submit" class="dropdown-item">
        Logout
    </button>
</form>