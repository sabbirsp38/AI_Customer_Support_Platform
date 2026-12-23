import { InboxPage } from "@/features/inbox/inbox";

export default async function Page({ params }: { params: Promise<{ org: string }> }) {
  const { org } = await params;
  return <InboxPage org={decodeURIComponent(org)} />;
}
