"use client";

import { useQuery } from "@tanstack/react-query";
import { api } from "@/lib/api/client";
import type { Analytics } from "@/lib/api/types";
import { PageHeader, QueryState } from "@/components/states";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

export function AnalyticsPage({ org }: { org: string }) {
  const query = useQuery({
    queryKey: ["analytics", org],
    queryFn: async () => (await api<Analytics>(`/organizations/${org}/analytics`)).data,
  });

  return (
    <>
      <PageHeader title="Analytics" description="Volume, resolution, handoff, feedback and token cost (ANA-1)." />
      <QueryState query={query}>
        {(data) => (
          <div className="space-y-6">
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
              {[
                ["Conversations", data.volume],
                ["Resolution rate", `${Math.round(data.resolution_rate * 100)}%`],
                ["Handoff rate", `${Math.round(data.handoff_rate * 100)}%`],
                ["Token cost", `$${data.tokens.cost.toFixed(4)}`],
              ].map(([label, value]) => (
                <Card key={String(label)}>
                  <CardHeader>
                    <CardTitle className="text-sm text-muted-foreground">{label}</CardTitle>
                  </CardHeader>
                  <CardContent className="text-2xl font-semibold">{value}</CardContent>
                </Card>
              ))}
            </div>
            <Card>
              <CardHeader>
                <CardTitle>Usage this period</CardTitle>
              </CardHeader>
              <CardContent className="space-y-1 text-sm">
                <p>
                  Messages: {data.usage.messages}
                  {data.usage.limits.messages ? ` / ${data.usage.limits.messages}` : ""}
                </p>
                <p>
                  Bots: {data.usage.bots}
                  {data.usage.limits.bots ? ` / ${data.usage.limits.bots}` : ""}
                </p>
                <p>Feedback: {data.feedback.up} up, {data.feedback.down} down</p>
              </CardContent>
            </Card>
            <Card>
              <CardHeader>
                <CardTitle>Unanswered questions</CardTitle>
              </CardHeader>
              <CardContent>
                <ul className="list-disc space-y-1 pl-5 text-sm">
                  {data.unanswered_questions.map((question) => (
                    <li key={question}>{question}</li>
                  ))}
                </ul>
              </CardContent>
            </Card>
          </div>
        )}
      </QueryState>
    </>
  );
}
