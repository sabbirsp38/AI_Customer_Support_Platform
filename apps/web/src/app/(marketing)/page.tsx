import type { Metadata } from "next";
import Link from "next/link";
import { BookOpen, Bot, MessageSquare, ShieldCheck, Sparkles, Users } from "lucide-react";
import { buttonVariants } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { cn } from "@/lib/utils";

export const metadata: Metadata = {
  title: "AI Customer Support Platform — Cited answers from your knowledge",
  description:
    "Upload documents and FAQs, embed a chat widget, and hand off to human agents when the AI cannot help.",
  alternates: { canonical: "/" },
};

const features = [
  {
    icon: Bot,
    title: "Support bots",
    description: "Create bots with tone, language, welcome message and instructions, then test them in the playground.",
  },
  {
    icon: BookOpen,
    title: "Knowledge ingestion",
    description: "Upload PDFs and documents, crawl allowed websites, and add FAQs that become searchable after indexing.",
  },
  {
    icon: Sparkles,
    title: "Cited answers",
    description: "Hybrid retrieval stays scoped to the organization and bot, and answers cite the sources they used.",
  },
  {
    icon: MessageSquare,
    title: "Website widget",
    description: "Embed an isolated chat widget with color, position and allowed domains, plus streaming replies.",
  },
  {
    icon: Users,
    title: "Human handoff",
    description: "Agents take over from the inbox, reply, add notes and resolve conversations in realtime.",
  },
  {
    icon: ShieldCheck,
    title: "Tenant isolation",
    description: "Organizations, roles, billing and audit logs keep every tenant's knowledge and conversations separate.",
  },
];

export default function HomePage() {
  return (
    <>
      <section className="mx-auto max-w-6xl px-4 py-20 text-center sm:px-6 sm:py-28">
        <p className="mb-4 inline-flex rounded-full border border-border bg-card px-3 py-1 text-sm text-muted-foreground">
          Cited AI support for your website
        </p>
        <h1 className="mx-auto max-w-3xl text-4xl font-bold tracking-tight sm:text-6xl">
          Accurate answers from your own knowledge
        </h1>
        <p className="mx-auto mt-6 max-w-2xl text-lg text-muted-foreground">
          Upload documents, crawl your help center, embed a chat widget, and hand off to a human when the assistant is unsure.
        </p>
        <div className="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
          <Link href="/register" className={cn(buttonVariants({ size: "lg" }))}>
            Create your account
          </Link>
          <Link href="/pricing" className={cn(buttonVariants({ size: "lg", variant: "outline" }))}>
            View pricing
          </Link>
        </div>
      </section>

      <section aria-labelledby="features-heading" className="border-y border-border bg-card">
        <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6">
          <h2 id="features-heading" className="text-center text-3xl font-semibold tracking-tight">
            Everything you need to support customers with AI
          </h2>
          <div className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {features.map((feature) => (
              <Card key={feature.title}>
                <CardHeader>
                  <feature.icon className="mb-2 h-6 w-6 text-primary" aria-hidden="true" />
                  <CardTitle>{feature.title}</CardTitle>
                  <CardDescription>{feature.description}</CardDescription>
                </CardHeader>
                <CardContent />
              </Card>
            ))}
          </div>
        </div>
      </section>

      <section className="mx-auto max-w-4xl px-4 py-20 text-center sm:px-6">
        <h2 className="text-3xl font-semibold tracking-tight">Ready to launch your first bot?</h2>
        <p className="mt-3 text-muted-foreground">Create an organization, add knowledge, and embed the widget on your site.</p>
        <Link href="/register" className={cn(buttonVariants({ size: "lg" }), "mt-6")}>
          Get started for free
        </Link>
      </section>
    </>
  );
}
