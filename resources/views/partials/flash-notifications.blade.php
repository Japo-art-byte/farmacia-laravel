@php
    $flashNotifications = [];

    $flashKeys = array_unique(array_merge(
        session()->get('_flash.old', []),
        session()->get('_flash.new', []),
    ));

    foreach ($flashKeys as $key) {
        if (in_array($key, ['errors', '_old_input'], true)) {
            continue;
        }

        $message = session($key);

        if ($key === 'verified' && $message === true) {
            $message = 'Correo verificado correctamente.';
        } elseif ($key === 'resent' && $message === true) {
            $message = 'Se envió un nuevo enlace de verificación.';
        }

        if (! is_string($message) || trim($message) === '') {
            continue;
        }

        $icon = match ($key) {
            'success', 'verified' => 'success',
            'error', 'danger', 'failed' => 'error',
            'warning' => 'warning',
            default => 'info',
        };

        $flashNotifications[] = [
            'icon' => $icon,
            'message' => $message,
        ];
    }
@endphp

@if ($flashNotifications !== [])
    <script src="{{ asset('assets/extensions/sweetalert2/sweetalert2.all.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            for (const notification of {{ Illuminate\Support\Js::from($flashNotifications) }}) {
                await Swal.fire({
                    position: 'top-end',
                    icon: notification.icon,
                    title: notification.message,
                    showConfirmButton: false,
                    timer: 5000,
                });
            }
        });
    </script>
@endif
