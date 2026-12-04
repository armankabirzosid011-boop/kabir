import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { authService } from "@/services/auth";
import { ArrowLeft, Loader2, MailCheck } from "lucide-react";
import { useState } from "react";

const RECOVERY_MESSAGE =
	"If an account exists with this email address, password recovery instructions will be sent.";

export default function PasswordRecoveryRequest({
	onBack,
}: {
	onBack: () => void;
}) {
	const [email, setEmail] = useState("");
	const [isSubmitting, setIsSubmitting] = useState(false);
	const [isSubmitted, setIsSubmitted] = useState(false);
	const [error, setError] = useState("");

	const submitRequest = async (event: React.FormEvent<HTMLFormElement>) => {
		event.preventDefault();
		setError("");
		setIsSubmitting(true);
		try {
			await authService.requestPasswordReset(email.trim());
			setIsSubmitted(true);
		} catch (requestError: unknown) {
			setError(
				requestError instanceof Error
					? requestError.message
					: "Could not request password recovery. Please try again.",
			);
		} finally {
			setIsSubmitting(false);
		}
	};

	if (isSubmitted) {
		return (
			<section className="space-y-5 py-2" aria-live="polite">
				<div className="text-center">
					<MailCheck className="mx-auto mb-3 size-10 text-primary" />
					<h2 className="text-lg font-semibold">Check your email</h2>
					<p className="mt-2 text-sm text-muted-foreground">
						{RECOVERY_MESSAGE}
					</p>
				</div>
				<Button
					type="button"
					variant="outline"
					className="w-full"
					onClick={onBack}
				>
					<ArrowLeft className="mr-2 size-4" />
					Back to login
				</Button>
			</section>
		);
	}

	return (
		<section className="space-y-4 py-2">
			<div>
				<h2 className="text-lg font-semibold">Recover your password</h2>
				<p className="mt-1 text-sm text-muted-foreground">
					Enter the email address registered with your account.
				</p>
			</div>
			<form onSubmit={submitRequest} className="space-y-4">
				<div className="space-y-1.5">
					<Label htmlFor="recovery-email">Registered email</Label>
					<Input
						id="recovery-email"
						type="email"
						autoComplete="email"
						required
						maxLength={254}
						value={email}
						onChange={(event) => setEmail(event.target.value)}
						disabled={isSubmitting}
					/>
				</div>
				{error && (
					<p className="text-sm text-destructive" role="alert">
						{error}
					</p>
				)}
				<Button type="submit" className="w-full" disabled={isSubmitting}>
					{isSubmitting && <Loader2 className="mr-2 size-4 animate-spin" />}
					{isSubmitting ? "Sending request..." : "Send recovery instructions"}
				</Button>
			</form>
			<Button type="button" variant="ghost" className="w-full" onClick={onBack}>
				<ArrowLeft className="mr-2 size-4" />
				Back to login
			</Button>
		</section>
	);
}
