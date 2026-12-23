import type { Metadata } from "next";
import { Suspense } from "react";
import { LoginForm } from "@/features/auth/login-form";
import { LoadingState } from "@/components/states";

export const metadata: Metadata = {
  title: "Sign in",
  description: "Sign in to your AI Customer Support Platform account.",
};

export default function LoginPage() {
  return (
    <Suspense fallback={<LoadingState />}>
      <LoginForm />
    </Suspense>
  );
}
