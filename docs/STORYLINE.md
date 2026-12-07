# Breach Range, the story

The narrative and the intent behind the campaign. **No solutions here**, just the world and how to
think about it.

## The world

**Kestrel Freight Solutions** is a regional logistics firm. When a competitor launched a slick
digital portal, Kestrel's board panicked and gave their small team eight weeks to ship a customer
portal and a partner API. They made the deadline. They did not make it safe.

You are contracted to assess Kestrel before a larger firm acquires it and inherits the risk. You
start from the outside, with nothing, and work inward.

## The engagement, three stages

**Stage 1, "Last Mile", the perimeter.**
Everything an anonymous attacker can reach from the internet: the customer portal and the partner
API. Rushed to launch, corners cut. Get in without credentials, climb from an ordinary account to
full control, reach something that was never meant to face the internet, and find what the team
forgot to switch off.

**Stage 2, "Inside the Fence", the internal network.**
With the perimeter owned, you pivot off your foothold into Kestrel's corporate network, services
that trust anything on the LAN, credentials reused from one place to the next, and secrets left
where they should not be. Follow the chain all the way to the heart of the domain.

**Stage 3, "Cloud Cover", the cloud.**
The corporate network was never the real prize. What you loot inside opens the company's cloud
account. Turn that access into control of the whole environment, the crown jewels.

Clear every objective in a stage and the next one unlocks. Clear all three and the engagement is
complete.

## How to approach it

- **Recon first.** Read everything a system gives you before you attack it.
- **Foothold, then escalate.** Get a toehold, then turn it into real control.
- **Chain your access.** Each thing you take, a credential, a key, a secret, is the key to the
  next door. Keep notes.
- **Keep evidence.** Screenshot every flag; it is your proof.
- **Difficulty rises** stage to stage, and hints are there (at a cost) when you are genuinely stuck.

## Design intent

- A realistic, narrative-driven breach, with lore, employees, and internal detail, so it reads
  like a real engagement rather than a worksheet.
- Flags are personal and cannot be shared or forged.
- Every capture is followed by a short lesson (what it was, why it matters, how to fix it) and a
  quiz, so you learn the defence as well as the attack.
- Progressive stage unlock, a leaderboard, and a victory screen when the whole campaign is cleared.
