<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const form = useForm({
    name: '',
    fullname: '',
    address: '',
    contact_no: '',
    email: '',
    password: '',
    password_confirmation: '',
    terms: false,
});

const showPassword = ref(false);
const showConfirmPassword = ref(false);

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};

const togglePasswordVisibility = () => {
    showPassword.value = !showPassword.value;
};

const toggleConfirmPasswordVisibility = () => {
    showConfirmPassword.value = !showConfirmPassword.value;
};
</script>

<template>
    <Head title="Register" />

    <AuthenticationCard>
        <template #logo>
            <AuthenticationCardLogo />
        </template>

        <div class="text-center mb-8">
            <h2 class="text-3xl font-bold text-gray-900 mb-2">Join ThriftologyBH</h2>
            <p class="text-gray-600">Create your account to start shopping and bidding</p>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <div>
                <InputLabel for="name" value="Username" />
                <TextInput
                    id="name"
                    v-model="form.name"
                    type="text"
                    class="mt-1 block w-full rounded-lg"
                    required
                    autofocus
                    placeholder="Choose a username"
                />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="fullname" value="Full Name" />
                <TextInput
                    id="fullname"
                    v-model="form.fullname"
                    type="text"
                    class="mt-1 block w-full rounded-lg"
                    required
                    placeholder="Enter your full name"
                />
                <InputError class="mt-2" :message="form.errors.fullname" />
            </div>

            <div>
                <InputLabel for="address" value="Address (Bahrain only)" />
                <textarea
                    id="address"
                    v-model="form.address"
                    class="mt-1 block w-full rounded-lg resize-none"
                    rows="3"
                    required
                    placeholder="Enter your complete address in Bahrain"
                ></textarea>
                <p class="text-xs text-gray-500 mt-1">Only Bahrain addresses are accepted</p>
                <InputError class="mt-2" :message="form.errors.address" />
            </div>

            <div>
                <InputLabel for="contact_no" value="Contact Number (Bahrain)" />
                <div class="relative">
                    <TextInput
                        id="contact_no"
                        v-model="form.contact_no"
                        type="tel"
                        class="mt-1 block w-full rounded-lg pl-16"
                        required
                        placeholder="Enter your Bahrain contact number"
                    />
                    <div class="absolute left-3 top-1/2 transform -translate-y-1/2">
                        <span class="text-gray-500 text-sm">🇧🇭 +973</span>
                    </div>
                </div>
                <p class="text-xs text-gray-500 mt-1">Only Bahrain numbers are accepted</p>
                <InputError class="mt-2" :message="form.errors.contact_no" />
            </div>

            <div>
                <InputLabel for="email" value="Email Address" />
                <TextInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="mt-1 block w-full rounded-lg"
                    required
                    placeholder="Enter your email address"
                />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="password" value="Password" />
                <div class="relative">
                    <TextInput
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        class="mt-1 block w-full rounded-lg pr-12"
                        required
                        placeholder="Create a strong password"
                    />
                    <button
                        type="button"
                        @click="togglePasswordVisibility"
                        class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500"
                    >
                        <span v-if="showPassword">Hide</span>
                        <span v-else>Show</span>
                    </button>
                </div>
                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div>
                <InputLabel for="password_confirmation" value="Confirm Password" />
                <div class="relative">
                    <TextInput
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        :type="showConfirmPassword ? 'text' : 'password'"
                        class="mt-1 block w-full rounded-lg pr-12"
                        required
                        placeholder="Confirm your password"
                    />
                    <button
                        type="button"
                        @click="toggleConfirmPasswordVisibility"
                        class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500"
                    >
                        <span v-if="showConfirmPassword">Hide</span>
                        <span v-else>Show</span>
                    </button>
                </div>
                <InputError class="mt-2" :message="form.errors.password_confirmation" />
            </div>

            <div v-if="$page.props.jetstream.hasTermsAndPrivacyPolicyFeature" class="bg-gray-50 p-4 rounded-lg">
                <InputLabel for="terms">
                    <div class="flex items-start">
                        <Checkbox id="terms" v-model:checked="form.terms" name="terms" required class="mt-1" />
                        <div class="ms-3">
                            <p class="text-sm text-gray-700">
                                I agree to the <a target="_blank" :href="route('terms.show')" class="text-rose-800 underline">Terms of Service</a> and <a target="_blank" :href="route('policy.show')" class="text-rose-800 underline">Privacy Policy</a>
                            </p>
                        </div>
                    </div>
                    <InputError class="mt-2" :message="form.errors.terms" />
                </InputLabel>
            </div>

            <div class="flex items-center justify-between pt-4">
                <Link :href="route('login')" class="text-sm text-gray-600 underline">
                    Already have an account?
                </Link>

                <PrimaryButton
                    class="bg-gradient-to-r from-rose-900 to-amber-500 text-white font-semibold py-2 px-6 rounded-lg"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    <span v-if="form.processing">Creating Account...</span>
                    <span v-else>Create Account</span>
                </PrimaryButton>
            </div>
        </form>
    </AuthenticationCard>
</template>
