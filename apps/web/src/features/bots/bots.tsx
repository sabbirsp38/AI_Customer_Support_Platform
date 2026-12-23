"use client";

import Link from "next/link";
import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api/client";
import type { Bot } from "@/lib/api/types";
import { can, useMe } from "@/lib/hooks";
import { EmptyState, FieldError, FormError, PageHeader, QueryState } from "@/components/states";
import { Button, buttonVariants } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Input, NativeSelect, Textarea } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { cn } from "@/lib/utils";

const schema = z.object({
  name: z.string().trim().min(2).max(120),
  tone: z.string().min(2).max(40),
  language: z.string().min(2).max(12),
  welcome_message: z.string().min(2).max(500),
  instructions: z.string().max(4000),
});

export function BotsPage({ org }: { org: string }) {
  const me = useMe();
  const queryClient = useQueryClient();
  const [formError, setFormError] = useState<string | null>(null);
  const canManage = can(me.data, org, "bots.manage");
  const query = useQuery({
    queryKey: ["bots", org],
    queryFn: async () => (await api<Bot[]>(`/organizations/${org}/bots`)).data,
  });
  const form = useForm({
    resolver: zodResolver(schema),
    defaultValues: {
      name: "",
      tone: "friendly",
      language: "en",
      welcome_message: "Hi! I am an AI assistant. Ask me anything from our help center.",
      instructions: "",
    },
  });
  const create = useMutation({
    mutationFn: (values: z.infer<typeof schema>) => api<Bot>(`/organizations/${org}/bots`, { method: "POST", body: values }),
    onSuccess: async () => {
      toast.success("Bot created.");
      form.reset();
      await queryClient.invalidateQueries({ queryKey: ["bots", org] });
    },
    onError: (error) => setFormError(errorMessage(error)),
  });

  return (
    <>
      <PageHeader title="Bots" description="Create support bots, then add knowledge and install the widget." />
      {canManage ? (
        <Card className="mb-6">
          <CardHeader>
            <CardTitle>New bot</CardTitle>
            <CardDescription>Name, tone, language, welcome message and instructions (BOT-1).</CardDescription>
          </CardHeader>
          <CardContent>
            <form
              className="grid gap-3"
              onSubmit={form.handleSubmit((values) => {
                setFormError(null);
                create.mutate(values);
              })}
            >
              <div className="grid gap-3 sm:grid-cols-3">
                <div className="space-y-2">
                  <Label htmlFor="bot-name">Name</Label>
                  <Input id="bot-name" {...form.register("name")} />
                  <FieldError id="bot-name-error" message={form.formState.errors.name?.message} />
                </div>
                <div className="space-y-2">
                  <Label htmlFor="bot-tone">Tone</Label>
                  <NativeSelect id="bot-tone" {...form.register("tone")}>
                    <option value="friendly">Friendly</option>
                    <option value="professional">Professional</option>
                    <option value="concise">Concise</option>
                  </NativeSelect>
                </div>
                <div className="space-y-2">
                  <Label htmlFor="bot-language">Language</Label>
                  <Input id="bot-language" {...form.register("language")} />
                </div>
              </div>
              <div className="space-y-2">
                <Label htmlFor="bot-welcome">Welcome message</Label>
                <Input id="bot-welcome" {...form.register("welcome_message")} />
              </div>
              <div className="space-y-2">
                <Label htmlFor="bot-instructions">Instructions</Label>
                <Textarea id="bot-instructions" {...form.register("instructions")} />
              </div>
              <FormError message={formError} />
              <Button type="submit" disabled={create.isPending}>
                {create.isPending ? "Creating…" : "Create bot"}
              </Button>
            </form>
          </CardContent>
        </Card>
      ) : null}
      <QueryState query={query} isEmpty={(items) => items.length === 0} empty={<EmptyState title="No bots yet" description="Create a bot to start answering visitors." />}>
        {(bots) => (
          <div className="grid gap-4 md:grid-cols-2">
            {bots.map((bot) => (
              <Card key={bot.id}>
                <CardHeader>
                  <CardTitle>{bot.name}</CardTitle>
                  <CardDescription>{bot.settings.welcome_message}</CardDescription>
                </CardHeader>
                <CardContent className="flex flex-wrap gap-2">
                  <Link href={`/${org}/bots/${bot.id}/knowledge`} className={cn(buttonVariants({ size: "sm" }))}>
                    Knowledge
                  </Link>
                  <Link href={`/${org}/bots/${bot.id}/playground`} className={cn(buttonVariants({ size: "sm", variant: "outline" }))}>
                    Playground
                  </Link>
                  <Link href={`/${org}/bots/${bot.id}/appearance`} className={cn(buttonVariants({ size: "sm", variant: "outline" }))}>
                    Appearance
                  </Link>
                  <Link href={`/${org}/bots/${bot.id}/install`} className={cn(buttonVariants({ size: "sm", variant: "outline" }))}>
                    Install
                  </Link>
                </CardContent>
              </Card>
            ))}
          </div>
        )}
      </QueryState>
    </>
  );
}
