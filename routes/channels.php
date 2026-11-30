<?php

/*
 * The room channel (room.{uuid}) is a public channel.
 *
 * Guest candidates have no authenticated session, so the channel cannot be
 * private or presence — those require an authorized user. The unguessable
 * room UUID acts as the access token instead. Public channels need no
 * authorization callback, so none is registered here.
 */
