"use client";

import { useState } from "react";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api/client";
import { FormError, PageHeader } from "@/components/states";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";

export function DataSettingsPage({ org }: { org: string }) {
  const [error, setError] = useState<string | null>(null);

  async function exportData() {
    setError(null);
    try {
      const result = await api<{ conversations: unknown }>(`/organizations/${org}/settings/data/export`);
      const blob = new Blob([JSON.stringify(result.data, null, 2)], { type: "application/json" });
      const url = URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = url;
      link.download = `${org}-conversations.json`;
      link.click();
      URL.revokeObjectURL(url);
    } catch (err) {
      setError(errorMessage(err));
    }
  }

  async function deleteData() {
    setError(null);
    try {
      await api(`/organizations/${org}/settings/data`, { method: "DELETE" });
      toast.success("Conversation data deleted.");
    } catch (err) {
      setError(errorMessage(err));
    }
  }

  return (
    <>
      <PageHeader title="Data" description="Export or delete conversation data. Default retention is 90 days." />
      <Card>
        <CardHeader>
          <CardTitle>Retention and requests</CardTitle>
          <CardDescription>Card numbers and passwords are masked in logs. Visitors are told they are chatting with AI.</CardDescription>
        </CardHeader>
        <CardContent className="flex flex-wrap gap-2">
          <Button onClick={() => void exportData()}>Export conversations</Button>
          <Button variant="destructive" onClick={() => void deleteData()}>
            Delete conversations
          </Button>
          <FormError message={error} />
        </CardContent>
      </Card>
    </>
  );
}
