import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

// Alta de una carpintería nueva: crea la carpintería y su administrador.
// Cada carpintería ve únicamente sus propios datos.
export default function RegisterWorkshop() {
    const { data, setData, post, processing, errors, reset } = useForm({
        workshop: '',
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('workshop.register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    const field = (id, label, type = 'text', autoComplete = 'off', focus = false) => (
        <div className="mt-4">
            <InputLabel htmlFor={id} value={label} />
            <TextInput
                id={id}
                type={type}
                name={id}
                value={data[id]}
                className="mt-1 block w-full"
                autoComplete={autoComplete}
                isFocused={focus}
                onChange={(e) => setData(id, e.target.value)}
            />
            <InputError message={errors[id]} className="mt-2" />
        </div>
    );

    return (
        <GuestLayout>
            <Head title="Registrar carpintería" />

            <h1 className="text-lg font-semibold text-gray-800">Registrar mi carpintería</h1>
            <p className="mt-1 text-sm text-gray-600">
                Tú quedas como administrador. Después das de alta a tus operarios desde Usuarios.
                Solo las cuentas de tu carpintería ven sus datos.
            </p>

            <form onSubmit={submit}>
                {field('workshop', 'Nombre de la carpintería', 'text', 'organization', true)}
                {field('name', 'Tu nombre', 'text', 'name')}
                {field('email', 'Correo (para iniciar sesión)', 'email', 'username')}
                {field('password', 'Contraseña (mínimo 8 caracteres)', 'password', 'new-password')}
                {field('password_confirmation', 'Repite la contraseña', 'password', 'new-password')}

                <div className="mt-6 flex items-center justify-between">
                    <Link href={route('login')} className="text-sm text-gray-600 underline">
                        Ya tengo cuenta
                    </Link>
                    <PrimaryButton disabled={processing}>Registrar</PrimaryButton>
                </div>
            </form>
        </GuestLayout>
    );
}
