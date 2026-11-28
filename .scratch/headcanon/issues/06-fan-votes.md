# 06: Fan votes: vote on what happens next and see results

**What to build:** When an Episode with an open Vote reaches its Cliffhanger, a two-option card appears over the frozen frame. A Viewer with Episode access casts one Ballot and sees results in place (percentages, their pick, total). Closed Votes show the winning Option. Staff author Votes, see live counts, close them, pick the winner and link the Episode that resolves it.

**Blocked by:** 03

**Status:** ready-for-agent

- [ ] Schema for votes, vote_options, ballots; `GET /episodes/{id}/vote`, `POST /votes/{id}/ballots` with 403 (no access), 409 (already voted), 422 (closed); counts hidden until voted or closed
- [ ] Filament Votes resource: two Options, live counts, close + winner, resolving Episode; Livewire test for closing a Vote
- [ ] Seed Votes for Miss Malfoid episodes 1–7
- [ ] Mobile vote card triggered at the Cliffhanger, results in place, closed state; screen tests (vote → results; locked Viewer can't vote on a Locked episode; closed shows winner)
