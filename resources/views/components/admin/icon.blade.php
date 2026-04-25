@props([
    'name',
    'class' => 'h-5 w-5',
])

@switch($name)
    @case('dashboard')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
            <path d="M4 13.5h7V20H4zM13 4h7v6.5h-7zM13 13.5h7V20h-7zM4 4h7v7.5H4z" stroke-linejoin="round" />
        </svg>
        @break
    @case('members')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
            <path d="M16 19v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1" stroke-linecap="round" />
            <path d="M9.5 10A3.5 3.5 0 1 0 9.5 3a3.5 3.5 0 0 0 0 7ZM17.5 11.5a3 3 0 1 0 0-6M21 19v-1a3.5 3.5 0 0 0-2.7-3.4" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        @break
    @case('academic')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
            <path d="M12 4 3 8.5 12 13l9-4.5L12 4Z" stroke-linejoin="round" />
            <path d="M7 10.5V15c0 1.7 2.2 3 5 3s5-1.3 5-3v-4.5" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        @break
    @case('finance')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
            <path d="M4 7h16a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H4V7Z" stroke-linejoin="round" />
            <path d="M4 7.5V6a2 2 0 0 1 2-2h10" stroke-linecap="round" />
            <path d="M16 13h3" stroke-linecap="round" />
        </svg>
        @break
    @case('cards')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
            <rect x="3" y="5" width="18" height="14" rx="2.5" />
            <path d="M3 10h18M7 15h3" stroke-linecap="round" />
        </svg>
        @break
    @case('student-affairs')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
            <path d="M12 20s-6-3.4-6-9V6.5L12 4l6 2.5V11c0 5.6-6 9-6 9Z" stroke-linejoin="round" />
            <path d="m9.5 12 1.5 1.5 3.5-3.5" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        @break
    @case('administration')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
            <path d="M7 4h10l3 3v13H4V4h3Z" stroke-linejoin="round" />
            <path d="M14 4v4h4M8 12h8M8 16h6" stroke-linecap="round" />
        </svg>
        @break
    @case('system')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
            <path d="m12 3 7 4v5c0 4.3-2.8 7.8-7 9-4.2-1.2-7-4.7-7-9V7l7-4Z" stroke-linejoin="round" />
            <path d="M12 9.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5Z" />
        </svg>
        @break
    @default
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
            <circle cx="12" cy="12" r="9" />
        </svg>
@endswitch
