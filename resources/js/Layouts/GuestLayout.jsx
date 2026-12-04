import ApplicationLogo from '@/Components/ApplicationLogo';
import { Link } from '@inertiajs/react';

export default function GuestLayout({ children }) {
    return (
        <div className="flex min-h-screen flex-col items-center bg-gray-100 pt-6 sm:justify-center sm:pt-0">
            <div>
                <Link href="/">
                    <ApplicationLogo className="h-20 w-20 fill-current text-gray-500" />
                </Link>
            </div>

            <div className="mt-6 w-full overflow-hidden bg-white px-6 py-4 shadow-md sm:max-w-md sm:rounded-lg">
                {children}
            </div>

            <p className="mt-6 px-6 text-center text-xs text-gray-500">
                CarpiSys © 2026 Fabián Enrique Real Ramírez. Todos los derechos reservados.
                <br />
                <a href="/build/licencias-de-terceros.txt" target="_blank" rel="noopener" className="underline hover:text-gray-700">
                    Licencias de terceros
                </a>
            </p>
        </div>
    );
}
